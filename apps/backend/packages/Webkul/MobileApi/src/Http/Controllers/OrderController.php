<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Webkul\Product\Models\Product;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Models\OrderItem;

class OrderController extends Controller
{
    public function index(): JsonResponse
    {
        $user = Auth::user();

        $orders = Order::where('customer_email', $user->email)
            ->orWhere('customer_id', $user->id)
            ->orWhere('channel_type', 'mobile')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn ($o) => [
                'id' => $o->id,
                'increment_id' => $o->increment_id,
                'status' => $o->status,
                'status_label' => $o->status_label,
                'grand_total' => $o->base_grand_total,
                'items_count' => $o->total_qty_ordered,
                'customer_first_name' => $o->customer_first_name,
                'customer_mobile' => $o->customer_mobile,
                'customer_email' => $o->customer_email,
                'shop_id' => $o->shop_id,
                'created_at' => $o->created_at,
            ]);

        return response()->json(['orders' => $orders]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'customer_email' => 'required|email',
            'customer_name' => 'required|string|max:255',
            'customer_mobile' => 'nullable|string|max:20',
            'shop_id' => 'nullable|exists:shops,id',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.price' => 'required|numeric|min:0',
            'payment_mode' => 'nullable|string|max:50',
            'notes' => 'nullable|string',
        ]);

        $items = collect($data['items']);
        $total = $items->sum(fn ($i) => $i['qty'] * $i['price']);
        $totalQty = $items->sum('qty');

        $order = DB::transaction(function () use ($data, $items, $total, $totalQty) {
            $currency = config('app.currency', 'INR');

            $order = Order::create([
                'increment_id' => $this->nextMobileIncrementId(),
                'customer_email' => $data['customer_email'],
                'customer_first_name' => $data['customer_name'],
                'customer_last_name' => '',
                'customer_mobile' => $data['customer_mobile'] ?? null,
                'shop_id' => $data['shop_id'] ?? null,
                'channel_name' => 'mobile',
                'channel_type' => 'mobile',
                'is_guest' => 1,
                'base_currency_code' => $currency,
                'channel_currency_code' => $currency,
                'order_currency_code' => $currency,
                'total_item_count' => $items->count(),
                'total_qty_ordered' => $totalQty,
                'base_sub_total' => $total,
                'sub_total' => $total,
                'base_grand_total' => $total,
                'grand_total' => $total,
                'status' => 'pending_approval',
            ]);

            $this->syncOrderItems($order, $items->all());

            return $order;
        });

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'increment_id' => $order->increment_id,
        ], 201);
    }

    public function update(Request $request, $id): JsonResponse
    {
        $user = Auth::user();

        $order = Order::where('id', $id)
            ->where(function ($q) use ($user) {
                $q->where('customer_email', $user->email)
                    ->orWhere('channel_type', 'mobile');
            })
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($order->status !== 'pending_approval') {
            return response()->json(['message' => 'Only pending_approval orders can be edited'], 400);
        }

        $data = $request->validate([
            'customer_email' => 'sometimes|email',
            'customer_name' => 'sometimes|string|max:255',
            'customer_mobile' => 'nullable|string|max:20',
            'shop_id' => 'nullable|exists:shops,id',
            'items' => 'sometimes|array|min:1',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.qty' => 'required_with:items|integer|min:1',
            'items.*.price' => 'required_with:items|numeric|min:0',
        ]);

        if (isset($data['customer_email'])) {
            $order->customer_email = $data['customer_email'];
        }
        if (isset($data['customer_name'])) {
            $order->customer_first_name = $data['customer_name'];
        }
        if (array_key_exists('customer_mobile', $data)) {
            $order->customer_mobile = $data['customer_mobile'];
        }
        if (array_key_exists('shop_id', $data)) {
            $order->shop_id = $data['shop_id'];
        }

        DB::transaction(function () use ($order, $data) {
            if (isset($data['items'])) {
                $items = collect($data['items']);
                $total = $items->sum(fn ($i) => $i['qty'] * $i['price']);
                $totalQty = $items->sum('qty');

                $order->base_sub_total = $total;
                $order->sub_total = $total;
                $order->base_grand_total = $total;
                $order->grand_total = $total;
                $order->total_item_count = $items->count();
                $order->total_qty_ordered = $totalQty;

                $order->items()->delete();

                $this->syncOrderItems($order, $items->all());
            }

            $order->save();
        });

        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'increment_id' => $order->increment_id,
        ]);
    }

    public function show($id): JsonResponse
    {
        $user = Auth::user();

        $order = Order::where('id', $id)
            ->where(function ($q) use ($user) {
                $q->where('customer_email', $user->email)
                    ->orWhere('customer_id', $user->id)
                    ->orWhere('channel_type', 'mobile');
            })
            ->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        return response()->json([
            'order' => [
                'id' => $order->id,
                'increment_id' => $order->increment_id,
                'status' => $order->status,
                'status_label' => $order->status_label,
                'grand_total' => $order->base_grand_total,
                'sub_total' => $order->base_sub_total,
                'tax_amount' => $order->base_tax_amount,
                'shipping_amount' => $order->base_shipping_amount,
                'discount_amount' => $order->base_discount_amount,
                'customer_email' => $order->customer_email,
                'customer_first_name' => $order->customer_first_name,
                'customer_mobile' => $order->customer_mobile,
                'shop_id' => $order->shop_id,
                'items_count' => $order->total_qty_ordered,
                'items' => $order->items->map(fn ($i) => [
                    'id' => $i->id,
                    'product_id' => $i->product_id,
                    'name' => $i->name,
                    'sku' => $i->sku,
                    'qty' => $i->qty_ordered,
                    'price' => $i->base_price,
                    'total' => $i->base_total,
                ]),
                'created_at' => $order->created_at,
            ],
        ]);
    }

    private function syncOrderItems(Order $order, array $items): void
    {
        foreach ($items as $item) {
            $product = Product::where('visible_for_sales', true)->find($item['product_id']);

            if (! $product) {
                continue;
            }
            $itemTotal = $item['qty'] * $item['price'];

            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'sku' => $product?->sku ?? 'unknown',
                'name' => $product?->name ?? 'Unknown',
                'type' => $product?->type ?? 'simple',
                'product_type' => $product?->type ?? 'simple',
                'qty_ordered' => $item['qty'],
                'price' => $item['price'],
                'base_price' => $item['price'],
                'total' => $itemTotal,
                'base_total' => $itemTotal,
            ]);
        }
    }

    private function nextMobileIncrementId(): string
    {
        do {
            $incrementId = 'MOB-'.now()->format('YmdHis').'-'.random_int(1000, 9999);
        } while (Order::where('increment_id', $incrementId)->exists());

        return $incrementId;
    }
}
