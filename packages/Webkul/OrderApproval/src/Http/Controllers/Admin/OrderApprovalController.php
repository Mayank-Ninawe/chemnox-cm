<?php

namespace Webkul\OrderApproval\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Core\Helpers\ActivityLogger;
use Webkul\Notification\Services\NotificationHelper;
use Webkul\Sales\Repositories\OrderRepository;

class OrderApprovalController extends Controller
{
    protected $orderRepository;

    public function __construct(OrderRepository $orderRepository)
    {
        $this->orderRepository = $orderRepository;
    }

    public function index()
    {
        $orders = $this->orderRepository
            ->whereIn('status', ['pending', 'pending_payment', 'pending_approval'])
            ->orderBy('id', 'desc')
            ->get();

        return view('orderapproval::admin.index', compact('orders'));
    }

    public function approve($id)
    {
        $order = $this->orderRepository->findOrFail($id);

        $order->update([
            'status' => 'processing',
            'approved_by' => auth()->guard('admin')->user()->id,
            'approved_at' => now(),
        ]);

        app(ActivityLogger::class)->log(
            'order_approved',
            auth()->guard('admin')->user(),
            $order,
            "Order #{$order->increment_id} approved"
        );

        app(NotificationHelper::class)->send([
            'type' => 'order_approved',
            'title' => "Order #{$order->increment_id} Approved",
            'message' => "Order #{$order->increment_id} has been approved.",
            'link' => "/admin/sales/orders/{$order->id}",
            'order_id' => $order->id,
            'notifiable_type' => 'admin',
        ]);

        session()->flash('success', "Order #{$order->increment_id} approved");

        return redirect()->route('admin.order-approval.index');
    }

    public function reject(Request $request, $id)
    {
        $order = $this->orderRepository->findOrFail($id);

        $data = $request->validate([
            'rejection_reason' => 'nullable|string|max:1000',
        ]);

        $order->update([
            'status' => 'rejected',
            'approved_by' => auth()->guard('admin')->user()->id,
            'rejected_at' => now(),
            'rejection_reason' => $data['rejection_reason'] ?? null,
        ]);

        app(ActivityLogger::class)->log(
            'order_rejected',
            auth()->guard('admin')->user(),
            $order,
            "Order #{$order->increment_id} rejected".($data['rejection_reason'] ? ": {$data['rejection_reason']}" : '')
        );

        app(NotificationHelper::class)->send([
            'type' => 'order_rejected',
            'title' => "Order #{$order->increment_id} Rejected",
            'message' => "Order #{$order->increment_id} has been rejected.".($data['rejection_reason'] ? " Reason: {$data['rejection_reason']}" : ''),
            'link' => "/admin/sales/orders/{$order->id}",
            'order_id' => $order->id,
            'notifiable_type' => 'admin',
        ]);

        session()->flash('success', "Order #{$order->increment_id} rejected");

        return redirect()->route('admin.order-approval.index');
    }

    public function view($id)
    {
        $order = $this->orderRepository->findOrFail($id);

        return view('orderapproval::admin.view', compact('order'));
    }
}
