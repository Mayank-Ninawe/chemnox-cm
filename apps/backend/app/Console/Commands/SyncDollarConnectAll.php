<?php

namespace App\Console\Commands;

use App\Services\DollarConnectService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncDollarConnectAll extends Command
{
    protected $signature = 'dollar:sync-all {--skip-products : Skip syncing products}';

    protected $description = 'Sync products, accounts, groups, locations, receivable bills, statements, and pending orders from Dollar Connect';

    public function handle(DollarConnectService $service): int
    {
        $now = now();

        if (! $this->option('skip-products')) {
            $this->info('1/6 Syncing products...');
            $this->call('dollar:sync-products');
        }

        $this->info('2/6 Syncing account groups...');
        $groups = $service->fetchAccountGroups();
        foreach ($groups as $g) {
            $code = (string) ($g['code'] ?? '');
            if ($code === '') {
                continue;
            }
            DB::table('dc_account_groups')->updateOrInsert(
                ['code' => $code],
                ['name' => (string) ($g['name'] ?? ''), 'updated_at' => $now, 'created_at' => $now]
            );
        }
        $this->line('  Account groups: '.count($groups));

        $this->info('3/6 Syncing locations...');
        $locations = $service->fetchLocations();
        foreach ($locations as $loc) {
            $code = (string) ($loc['code'] ?? '');
            if ($code === '') {
                continue;
            }
            DB::table('dc_locations')->updateOrInsert(
                ['code' => $code],
                ['name' => (string) ($loc['name'] ?? ''), 'updated_at' => $now, 'created_at' => $now]
            );
        }
        $this->line('  Locations: '.count($locations));

        $this->info('4/6 Syncing accounts / customers...');
        $accounts = $service->fetchAccounts();
        $accountRows = [];
        foreach ($accounts as $acc) {
            $code = (string) ($acc['code'] ?? '');
            if ($code === '') {
                continue;
            }
            $accountRows[] = [
                'code' => $code,
                'name' => trim((string) ($acc['name'] ?? '')),
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach (array_chunk($accountRows, 200) as $chunk) {
            DB::table('dc_accounts')->upsert($chunk, ['code'], ['name', 'updated_at']);
        }
        $this->line('  Accounts: '.count($accountRows));

        $this->info('5/6 Syncing receivable bills & bill-wise statement...');
        $today = Carbon::today();
        $receivables = $service->fetchBillReceivable();
        $statements = $service->fetchBillWiseStatement();

        DB::transaction(function () use ($receivables, $statements, $today, $now) {
            DB::table('dc_bills')->whereIn('bill_type', ['receivable', 'statement'])->delete();

            $rows = [];
            foreach ($receivables as $r) {
                $invDate = $this->parseDate($r['Inv_Date'] ?? null);
                $dueDate = $this->parseDate($r['duedate'] ?? null);
                $outstanding = (float) ($r['Outstanding_Amt'] ?? 0);
                $daysOverdue = ($invDate && $outstanding > 0) ? max(0, Carbon::parse($invDate)->diffInDays($today, false)) : 0;

                $rows[] = [
                    'bill_type' => 'receivable',
                    'inv_no' => isset($r['Inv_No']) ? trim((string) $r['Inv_No']) : null,
                    'account_code' => isset($r['Account_Code']) ? (string) $r['Account_Code'] : null,
                    'account_name' => isset($r['Account_Name']) ? trim((string) $r['Account_Name']) : null,
                    'inv_date' => $invDate,
                    'due_date' => $dueDate,
                    'inv_amount' => (float) ($r['Inv_Amount'] ?? 0),
                    'outstanding_amount' => $outstanding,
                    'salesman' => isset($r['saleman1']) ? trim((string) $r['saleman1']) : null,
                    'days_overdue' => $daysOverdue,
                    'is_od_90_plus' => $outstanding > 0 && $daysOverdue >= 90,
                    'meta' => json_encode($r),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($statements as $s) {
                $invDate = $this->parseDate($s['dated'] ?? null);
                $dueDate = $this->parseDate($s['duedate'] ?? null);
                $bal = (float) ($s['bal'] ?? 0);
                $daysOverdue = ($invDate && $bal > 0) ? max(0, Carbon::parse($invDate)->diffInDays($today, false)) : 0;

                $rows[] = [
                    'bill_type' => 'statement',
                    'inv_no' => isset($s['refno']) ? trim((string) $s['refno']) : null,
                    'account_code' => isset($s['mastercode']) ? (string) $s['mastercode'] : null,
                    'account_name' => isset($s['account']) ? trim((string) $s['account']) : null,
                    'inv_date' => $invDate,
                    'due_date' => $dueDate,
                    'inv_amount' => (float) ($s['amount'] ?? 0),
                    'outstanding_amount' => $bal,
                    'salesman' => null,
                    'days_overdue' => $daysOverdue,
                    'is_od_90_plus' => $bal > 0 && $daysOverdue >= 90,
                    'meta' => json_encode($s),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 250) as $chunk) {
                DB::table('dc_bills')->insert($chunk);
            }
        });
        $this->line(sprintf('  Receivables: %d | Statements: %d', count($receivables), count($statements)));

        $this->info('6/6 Syncing pending orders...');
        $saleOrders = $service->fetchPendingOrders(12);
        $purchaseOrders = $service->fetchPendingOrders(14);
        DB::transaction(function () use ($saleOrders, $purchaseOrders, $now) {
            DB::table('dc_orders')->delete();
            $rows = [];
            foreach ([['sale', $saleOrders], ['purchase', $purchaseOrders]] as [$type, $list]) {
                foreach ($list as $o) {
                    $rows[] = [
                        'order_type' => $type,
                        'vch_no' => isset($o['vch_no']) ? (string) $o['vch_no'] : ($o['Inv_No'] ?? null),
                        'account_code' => isset($o['party_code']) ? (string) $o['party_code'] : ($o['Account_Code'] ?? null),
                        'account_name' => isset($o['party_name']) ? (string) $o['party_name'] : ($o['Account_Name'] ?? null),
                        'order_date' => $this->parseDate($o['date'] ?? $o['Inv_Date'] ?? null),
                        'amount' => (float) ($o['net_amt'] ?? $o['amount'] ?? 0),
                        'meta' => json_encode($o),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            foreach (array_chunk($rows, 200) as $chunk) {
                DB::table('dc_orders')->insert($chunk);
            }
        });
        $this->line(sprintf('  Pending sale orders: %d | Pending purchase orders: %d', count($saleOrders), count($purchaseOrders)));

        $this->info('Mapping Dollar Connect parties and invoices into native Bagisto dashboard...');
        $this->call('dollar:map-to-dashboard');

        $this->info('Dollar Connect full sync complete!');

        return self::SUCCESS;
    }

    private function parseDate($value): ?string
    {
        if (! $value) {
            return null;
        }

        try {
            return Carbon::parse((string) $value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
