<?php

namespace Webkul\PaymentCollection\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Core\Helpers\ActivityLogger;
use Webkul\PaymentCollection\Repositories\PaymentRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\ShopManagement\Repositories\ShopRepository;

class PaymentController extends Controller
{
    protected $paymentRepository;

    protected $orderRepository;

    protected $shopRepository;

    public function __construct(
        PaymentRepository $paymentRepository,
        OrderRepository $orderRepository,
        ShopRepository $shopRepository
    ) {
        $this->paymentRepository = $paymentRepository;
        $this->orderRepository = $orderRepository;
        $this->shopRepository = $shopRepository;
    }

    public function index()
    {
        $payments = $this->paymentRepository
            ->with(['order', 'shop', 'collector'])
            ->orderBy('id', 'desc')
            ->get();

        return view('paymentcollection::admin.index', compact('payments'));
    }

    public function create()
    {
        $orders = $this->orderRepository->whereNotNull('shop_id')->get();
        $shops = $this->shopRepository->all();

        return view('paymentcollection::admin.create', compact('orders', 'shops'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'shop_id' => 'required|exists:shops,id',
            'amount' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,upi,bank_transfer',
            'reference_no' => 'nullable|string|max:255',
            'payment_date' => 'required|date',
            'notes' => 'nullable|string',
        ]);

        $order = $this->orderRepository->find($data['order_id']);

        if (! $order || (int) $order->shop_id !== (int) $data['shop_id']) {
            return back()
                ->withInput()
                ->withErrors(['order_id' => 'Selected order does not belong to the selected shop.']);
        }

        $data['collected_by'] = auth()->guard('admin')->user()->id;

        $payment = $this->paymentRepository->create($data);

        app(ActivityLogger::class)->log(
            'payment_created',
            auth()->guard('admin')->user(),
            $payment,
            "Payment of {$data['amount']} recorded for order #{$data['order_id']}"
        );

        session()->flash('success', 'Payment recorded successfully');

        return redirect()->route('admin.payments.index');
    }

    public function dealerLedger(Request $request, $shopId)
    {
        $shop = $this->shopRepository->findOrFail($shopId);
        $payments = $this->paymentRepository->getDealerLedger($shopId);

        return view('paymentcollection::admin.ledger', compact('shop', 'payments'));
    }
}
