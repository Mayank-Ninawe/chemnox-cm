<?php

namespace Webkul\Dealer\Http\Controllers;

use Illuminate\Routing\Controller;
use Webkul\Sales\Repositories\OrderRepository;

class OrderController extends Controller
{
    protected $orderRepository;

    public function __construct(OrderRepository $orderRepository)
    {
        $this->orderRepository = $orderRepository;
    }

    public function index()
    {
        $dealer = auth()->guard('dealer')->user();

        $orders = $this->orderRepository
            ->where(function ($query) use ($dealer) {
                $query->where('customer_email', $dealer->email);

                if ($dealer->shop_id) {
                    $query->orWhere('shop_id', $dealer->shop_id);
                }
            })
            ->orderBy('id', 'desc')
            ->get();

        return view('dealer::orders.index', compact('orders'));
    }

    public function show($id)
    {
        $dealer = auth()->guard('dealer')->user();

        $order = $this->orderRepository->findOrFail($id);

        if ($order->customer_email !== $dealer->email
            && (! $dealer->shop_id || (int) $order->shop_id !== (int) $dealer->shop_id)
        ) {
            abort(403, 'Unauthorized');
        }

        return view('dealer::orders.show', compact('order'));
    }
}
