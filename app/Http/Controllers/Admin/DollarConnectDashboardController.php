<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Webkul\Product\Models\Product;

class DollarConnectDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->get('tab', 'receivables');
        $search = trim((string) $request->get('search', ''));
        $odOnly = (bool) $request->boolean('od_only');

        $stats = [
            'products' => Product::where('sku', 'like', 'DC-%')->count(),
            'chemnox_products' => Product::where('sku', 'like', 'CNX-%')->count(),
            'accounts' => DB::table('dc_accounts')->count(),
            'groups' => DB::table('dc_account_groups')->count(),
            'locations' => DB::table('dc_locations')->count(),
            'receivables' => DB::table('dc_bills')->where('bill_type', 'receivable')->count(),
            'outstanding_total' => (float) DB::table('dc_bills')->where('bill_type', 'receivable')->sum('outstanding_amount'),
            'od_90_count' => DB::table('dc_bills')->where('bill_type', 'receivable')->where('is_od_90_plus', true)->count(),
            'od_90_total' => (float) DB::table('dc_bills')->where('bill_type', 'receivable')->where('is_od_90_plus', true)->sum('outstanding_amount'),
            'statements' => DB::table('dc_bills')->where('bill_type', 'statement')->count(),
            'orders' => DB::table('dc_orders')->count(),
            'last_sync' => DB::table('dc_accounts')->max('updated_at') ?? DB::table('dc_bills')->max('updated_at'),
        ];

        $accounts = DB::table('dc_accounts')
            ->when($search !== '' && $tab === 'accounts', fn ($q) => $q->where(fn ($sub) => $sub->where('name', 'like', "%{$search}%")->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate(25, ['*'], 'accounts_page')
            ->withQueryString();

        $receivables = DB::table('dc_bills')
            ->where('bill_type', 'receivable')
            ->when($odOnly, fn ($q) => $q->where('is_od_90_plus', true))
            ->when($search !== '' && $tab === 'receivables', fn ($q) => $q->where(fn ($sub) => $sub->where('account_name', 'like', "%{$search}%")->orWhere('inv_no', 'like', "%{$search}%")->orWhere('account_code', 'like', "%{$search}%")))
            ->orderByDesc('is_od_90_plus')
            ->orderByDesc('days_overdue')
            ->orderByDesc('inv_date')
            ->paginate(25, ['*'], 'receivables_page')
            ->withQueryString();

        $statements = DB::table('dc_bills')
            ->where('bill_type', 'statement')
            ->when($search !== '' && $tab === 'statements', fn ($q) => $q->where(fn ($sub) => $sub->where('account_name', 'like', "%{$search}%")->orWhere('inv_no', 'like', "%{$search}%")))
            ->orderByDesc('inv_date')
            ->paginate(25, ['*'], 'statements_page')
            ->withQueryString();

        $groups = DB::table('dc_account_groups')->orderBy('name')->get();
        $locations = DB::table('dc_locations')->orderBy('name')->get();
        $orders = DB::table('dc_orders')->orderByDesc('order_date')->limit(100)->get();

        return view('admin::dollar-connect.index', compact(
            'tab',
            'search',
            'odOnly',
            'stats',
            'accounts',
            'receivables',
            'statements',
            'groups',
            'locations',
            'orders'
        ));
    }

    public function sync(): RedirectResponse
    {
        try {
            Artisan::call('dollar:sync-all');

            return redirect()
                ->route('admin.dollar-connect.index')
                ->with('success', 'Dollar Connect sync completed successfully.');
        } catch (\Throwable $e) {
            return redirect()
                ->route('admin.dollar-connect.index')
                ->with('error', 'Sync failed: '.$e->getMessage());
        }
    }
}
