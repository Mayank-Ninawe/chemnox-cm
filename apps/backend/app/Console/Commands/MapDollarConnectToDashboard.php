<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Webkul\Core\Models\Channel;
use Webkul\Customer\Models\Customer;
use Webkul\Customer\Models\CustomerGroup;
use Webkul\Sales\Models\Order;
use Webkul\ShopManagement\Models\Shop;
use Webkul\User\Models\Admin;

class MapDollarConnectToDashboard extends Command
{
    protected $signature = 'dollar:map-to-dashboard';

    protected $description = 'Map synced Dollar Connect receivable parties and invoices into native Bagisto customers, shops, and orders';

    public function handle(): int
    {
        $channel = Channel::first();
        $customerGroup = CustomerGroup::where('code', 'general')->first() ?? CustomerGroup::first();
        $defaultAdminId = Admin::orderBy('id')->value('id') ?? 1;
        $currency = config('app.currency', 'INR');

        if (! $channel || ! $customerGroup) {
            $this->error('Missing required Bagisto channel or customer group.');

            return self::FAILURE;
        }

        // 1. Unique billed parties from receivable invoices (excludes internal ledger heads like Cash/Tax/Round Off)
        $parties = DB::table('dc_bills')
            ->where('bill_type', 'receivable')
            ->whereNotNull('account_code')
            ->where('account_code', '!=', '')
            ->select('account_code', DB::raw('MAX(account_name) as account_name'))
            ->groupBy('account_code')
            ->orderBy('account_code')
            ->get();

        $this->info(sprintf('Mapping %d unique Dollar Connect parties to Customers & Shops...', $parties->count()));

        $customerIds = [];
        $shopIds = [];
        $customersCreated = 0;
        $shopsCreated = 0;
        $defaultPasswordHash = Hash::make(Str::random(24));

        foreach ($parties as $party) {
            $code = trim((string) $party->account_code);
            $name = trim((string) ($party->account_name ?: "DC Party {$code}"));
            $email = "dc-{$code}@chemnox.local";

            // Upsert native Bagisto Customer
            $customer = Customer::where('email', $email)->first();
            if (! $customer) {
                $customer = Customer::create([
                    'first_name' => Str::limit($name, 190, ''),
                    'last_name' => '',
                    'email' => $email,
                    'password' => $defaultPasswordHash,
                    'customer_group_id' => $customerGroup->id,
                    'channel_id' => $channel->id,
                    'status' => 1,
                    'is_verified' => 1,
                    'is_suspended' => 0,
                ]);
                $customersCreated++;
            }
            $customerIds[$code] = $customer->id;

            // Upsert Shop / Dealer (usable in Mobile App for visits, orders, payments)
            $shop = Shop::where('address', "ERP Code: {$code}")
                ->orWhere('name', $name)
                ->first();

            if (! $shop) {
                $shop = Shop::create([
                    'name' => Str::limit($name, 250, ''),
                    'address' => "ERP Code: {$code}",
                    'status' => 'active',
                    'created_by' => $defaultAdminId,
                ]);
                $shopsCreated++;
            }
            $shopIds[$code] = $shop->id;
        }

        // 2. Map receivable invoices into native Bagisto Orders (idempotent by increment_id = 'DC-' . inv_no)
        $bills = DB::table('dc_bills')
            ->where('bill_type', 'receivable')
            ->whereNotNull('inv_no')
            ->where('inv_no', '!=', '')
            ->orderBy('inv_date')
            ->get();

        $this->info(sprintf('Mapping %d Dollar Connect receivable invoices to Orders...', $bills->count()));

        $ordersCreated = 0;
        $ordersUpdated = 0;

        foreach ($bills as $bill) {
            $code = trim((string) $bill->account_code);
            $invNo = trim((string) $bill->inv_no);
            $incrementId = 'DC-'.$invNo;
            $amount = (float) $bill->inv_amount;
            $outstanding = (float) $bill->outstanding_amount;
            $status = $outstanding > 0 ? 'pending' : 'completed';
            $orderDate = $bill->inv_date ? $bill->inv_date.' 00:00:00' : now()->toDateTimeString();
            $partyName = trim((string) ($bill->account_name ?: "DC Party {$code}"));
            $email = "dc-{$code}@chemnox.local";

            $existing = Order::where('increment_id', $incrementId)->first();

            if ($existing) {
                if ($existing->status !== $status || (float) $existing->grand_total !== $amount) {
                    $existing->update([
                        'status' => $status,
                        'base_sub_total' => $amount,
                        'sub_total' => $amount,
                        'base_grand_total' => $amount,
                        'grand_total' => $amount,
                        'shop_id' => $shopIds[$code] ?? $existing->shop_id,
                    ]);
                    $ordersUpdated++;
                }
            } else {
                $order = Order::create([
                    'increment_id' => $incrementId,
                    'status' => $status,
                    'channel_name' => 'Dollar Connect',
                    'channel_type' => 'dollar_connect',
                    'channel_id' => $channel->id,
                    'is_guest' => 0,
                    'customer_id' => $customerIds[$code] ?? null,
                    'customer_type' => Customer::class,
                    'customer_email' => $email,
                    'customer_first_name' => Str::limit($partyName, 190, ''),
                    'customer_last_name' => '',
                    'shop_id' => $shopIds[$code] ?? null,
                    'base_currency_code' => $currency,
                    'channel_currency_code' => $currency,
                    'order_currency_code' => $currency,
                    'global_currency_code' => $currency,
                    'total_item_count' => 1,
                    'total_qty_ordered' => 1,
                    'base_sub_total' => $amount,
                    'sub_total' => $amount,
                    'base_grand_total' => $amount,
                    'grand_total' => $amount,
                ]);

                DB::table('orders')->where('id', $order->id)->update([
                    'created_at' => $orderDate,
                    'updated_at' => now(),
                ]);

                $ordersCreated++;
            }
        }

        $this->info(sprintf(
            'Dashboard mapping complete: customers_created=%d shops_created=%d orders_created=%d orders_updated=%d',
            $customersCreated,
            $shopsCreated,
            $ordersCreated,
            $ordersUpdated
        ));

        return self::SUCCESS;
    }
}
