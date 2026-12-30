<?php

namespace Webkul\MobileApi\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webkul\Attendance\Models\AttendanceRecord;
use Webkul\Attendance\Models\LocationTrack;
use Webkul\Expense\Models\Expense;
use Webkul\Notification\Services\NotificationHelper;
use Webkul\PaymentCollection\Models\Payment;
use Webkul\Product\Models\Product;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;
use Webkul\ShopManagement\Models\Visit;
use Webkul\TaskManagement\Models\Task;
use Webkul\User\Models\Admin;

class SyncController extends Controller
{
    use ImageHelper;

    public function sync(Request $request): JsonResponse
    {
        $user = Auth::user();
        $data = $request->validate([
            'operations' => 'sometimes|array',
            'operations.*.entity_type' => 'required|string|in:attendance,visit,expense,payment,task,order',
            'operations.*.action' => 'required|string|in:create,update',
            'operations.*.client_id' => 'required|string',
            'operations.*.payload' => 'required|array',
        ]);

        $results = [];

        if (empty($data['operations'])) {
            return response()->json(['results' => []]);
        }

        DB::beginTransaction();
        try {
            foreach ($data['operations'] as $op) {
                $result = $this->processOperation($user->id, $op);
                $results[] = $result;
            }
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json(['message' => 'Sync failed: '.$e->getMessage()], 500);
        }

        return response()->json(['results' => $results]);
    }

    protected function processOperation(int $userId, array $op): array
    {
        $payload = $op['payload'];

        if (! empty($op['client_id'])) {
            $existing = DB::table('sync_queue')
                ->where('client_id', $op['client_id'])
                ->where('status', 'synced')
                ->first();

            if ($existing) {
                return ['client_id' => $op['client_id'], 'status' => 'already_synced'];
            }

            DB::table('sync_queue')->updateOrInsert(
                ['client_id' => $op['client_id']],
                [
                    'entity_type' => $op['entity_type'],
                    'action' => $op['action'],
                    'payload' => json_encode($payload),
                    'user_id' => $userId,
                    'status' => 'processing',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $result = null;

        try {
            switch ($op['entity_type']) {
                case 'attendance':
                    if ($op['action'] === 'create' && isset($payload['type'])) {
                        if ($payload['type'] === 'start') {
                            AttendanceRecord::updateOrCreate(
                                ['user_id' => $userId, 'attendance_date' => Carbon::today()],
                                [
                                    'day_start_time' => $payload['timestamp'] ?? now(),
                                    'day_start_location' => ['lat' => $payload['latitude'] ?? 0, 'lng' => $payload['longitude'] ?? 0],
                                    'status' => 'active',
                                ]
                            );
                        } elseif ($payload['type'] === 'location') {
                            $attendance = AttendanceRecord::where('user_id', $userId)
                                ->where('attendance_date', Carbon::today())
                                ->where('status', 'active')->first();
                            if ($attendance) {
                                LocationTrack::create([
                                    'attendance_record_id' => $attendance->id,
                                    'user_id' => $userId,
                                    'tracked_at' => $payload['timestamp'] ?? now(),
                                    'latitude' => $payload['latitude'] ?? 0,
                                    'longitude' => $payload['longitude'] ?? 0,
                                ]);
                            }
                        }
                    }

                    $result = ['client_id' => $op['client_id'], 'status' => 'synced'];
                    break;

                case 'visit':
                    if ($op['action'] === 'create' && isset($payload['shop_id'])) {
                        $visit = Visit::create([
                            'shop_id' => $payload['shop_id'],
                            'user_id' => $userId,
                            'check_in_time' => $payload['check_in_time'] ?? now(),
                            'check_in_latitude' => $payload['latitude'] ?? null,
                            'check_in_longitude' => $payload['longitude'] ?? null,
                            'visit_date' => Carbon::today(),
                            'notes' => $payload['notes'] ?? null,
                        ]);

                        $visitor = Admin::find($userId);
                        if ($visitor && $visitor->manager_id) {
                            app(NotificationHelper::class)->sendToUser(
                                $visitor->manager_id,
                                'Visit Check-In (Sync)',
                                "{$visitor->name} checked in at shop #{$payload['shop_id']}.",
                                [
                                    'type' => 'visit_checkin',
                                    'additional_data' => ['visit_id' => $visit->id, 'shop_id' => $payload['shop_id']],
                                ]
                            );
                        }

                        $result = ['client_id' => $op['client_id'], 'status' => 'synced', 'server_id' => $visit->id];
                        break;
                    }

                    $result = ['client_id' => $op['client_id'], 'status' => 'synced'];
                    break;

                case 'expense':
                    if ($op['action'] === 'create') {
                        $billImage = null;
                        if (! empty($payload['bill_image'])) {
                            $billImage = $this->storeImage($payload['bill_image'], 'expense-bills');
                            if (empty($billImage)) {
                                $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Invalid bill image format'];
                                break;
                            }
                        }

                        $expense = Expense::create([
                            'user_id' => $userId,
                            'category' => $payload['category'] ?? 'misc',
                            'amount' => $payload['amount'] ?? 0,
                            'description' => $payload['description'] ?? null,
                            'bill_image' => $billImage,
                            'expense_date' => $payload['expense_date'] ?? Carbon::today(),
                            'status' => 'pending',
                        ]);

                        $result = ['client_id' => $op['client_id'], 'status' => 'synced', 'server_id' => $expense->id];
                        break;
                    }

                    $result = ['client_id' => $op['client_id'], 'status' => 'synced'];
                    break;

                case 'payment':
                    if ($op['action'] === 'create') {
                        $shopId = $payload['shop_id'] ?? null;
                        if (! $shopId) {
                            $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Shop not found'];
                            break;
                        }

                        $hasVisited = Visit::where('user_id', $userId)
                            ->where('shop_id', $shopId)
                            ->exists();
                        if (! $hasVisited) {
                            $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Shop not found'];
                            break;
                        }

                        $order = Order::find($payload['order_id'] ?? null);
                        if (! $order) {
                            $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Order not found'];
                            break;
                        }

                        if ((int) $order->shop_id !== (int) $shopId) {
                            $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Order not found'];
                            break;
                        }

                        $payment = Payment::create([
                            'order_id' => $payload['order_id'],
                            'shop_id' => $shopId,
                            'collected_by' => $userId,
                            'amount' => $payload['amount'],
                            'payment_mode' => $payload['payment_mode'] ?? 'cash',
                            'reference_no' => $payload['reference_no'] ?? null,
                            'payment_date' => $payload['payment_date'] ?? Carbon::today(),
                        ]);

                        $result = ['client_id' => $op['client_id'], 'status' => 'synced', 'server_id' => $payment->id];
                        break;
                    }

                    $result = ['client_id' => $op['client_id'], 'status' => 'synced'];
                    break;

                case 'task':
                    if ($op['action'] === 'update' && isset($payload['status'])) {
                        $task = Task::where('id', $payload['task_id'])->where('assigned_to', $userId)->first();
                        if ($task) {
                            $updateData = ['status' => $payload['status']];
                            if ($payload['status'] === 'completed') {
                                $updateData['completed_at'] = now();
                            }
                            if (! empty($payload['latitude'])) {
                                $updateData['latitude'] = $payload['latitude'];
                            }
                            if (! empty($payload['longitude'])) {
                                $updateData['longitude'] = $payload['longitude'];
                            }
                            if (! empty($payload['proof_image'])) {
                                $stored = $this->storeImage($payload['proof_image'], 'proofs');
                                if (empty($stored)) {
                                    $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Invalid proof image format'];
                                    break;
                                }
                                $updateData['proof_image'] = $stored;
                            }
                            if (! empty($payload['proof_notes'])) {
                                $updateData['proof_notes'] = $payload['proof_notes'];
                            }
                            if (! empty($payload['proof_image']) || ! empty($payload['proof_notes'])) {
                                $updateData['proof_submitted_at'] = now();
                            }
                            $task->update($updateData);

                            $result = ['client_id' => $op['client_id'], 'status' => 'synced', 'server_id' => $task->id];
                            break;
                        }

                        $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Task not found'];
                        break;
                    }

                    $result = ['client_id' => $op['client_id'], 'status' => 'synced'];
                    break;

                case 'order':
                    if ($op['action'] === 'create') {
                        $itemTotal = 0;
                        if (! empty($payload['items'])) {
                            $itemTotal = collect($payload['items'])->sum(fn ($i) => ($i['qty'] ?? 1) * ($i['price'] ?? 0));
                        }
                        $total = $payload['total'] ?? $itemTotal;

                        $order = Order::create([
                            'customer_email' => $payload['customer_email'] ?? 'customer@example.com',
                            'customer_first_name' => $payload['customer_name'] ?? 'Customer',
                            'shop_id' => $payload['shop_id'] ?? null,
                            'channel_name' => 'mobile',
                            'channel_type' => 'mobile',
                            'is_guest' => 1,
                            'order_currency_code' => config('app.currency', 'INR'),
                            'base_sub_total' => $total,
                            'sub_total' => $total,
                            'base_grand_total' => $total,
                            'grand_total' => $total,
                            'base_total_to_pay' => $total,
                            'total_to_pay' => $total,
                            'status' => 'pending_approval',
                        ]);

                        if (! empty($payload['items'])) {
                            foreach ($payload['items'] as $item) {
                                $product = Product::find($item['product_id'] ?? null);
                                $itemQty = $item['qty'] ?? 1;
                                $itemPrice = $item['price'] ?? 0;
                                $itemRowTotal = $itemQty * $itemPrice;

                                OrderItem::create([
                                    'order_id' => $order->id,
                                    'product_id' => $item['product_id'] ?? null,
                                    'sku' => $product?->sku ?? 'unknown',
                                    'name' => $product?->name ?? 'Unknown',
                                    'type' => $product?->type ?? 'simple',
                                    'qty_ordered' => $itemQty,
                                    'price' => $itemPrice,
                                    'base_price' => $itemPrice,
                                    'total' => $itemRowTotal,
                                    'base_total' => $itemRowTotal,
                                ]);
                            }
                        }

                        $result = ['client_id' => $op['client_id'], 'status' => 'synced', 'server_id' => $order->id];
                        break;
                    }

                    $result = ['client_id' => $op['client_id'], 'status' => 'synced'];
                    break;

                default:
                    $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => 'Unknown entity'];
                    break;
            }
        } catch (\Exception $e) {
            $result = ['client_id' => $op['client_id'], 'status' => 'failed', 'error' => $e->getMessage()];
        }

        $finalResult = $result ?? ['client_id' => $op['client_id'] ?? null, 'status' => 'failed'];

        if (! empty($op['client_id'])) {
            DB::table('sync_queue')
                ->where('client_id', $op['client_id'])
                ->update(['status' => $finalResult['status'], 'updated_at' => now()]);
        }

        return $finalResult;
    }
}
