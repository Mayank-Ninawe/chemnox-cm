<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Webkul\ShopManagement\Repositories\ShopRepository;

class ShopController extends Controller
{
    protected $shopRepository;

    public function __construct(ShopRepository $shopRepository)
    {
        $this->shopRepository = $shopRepository;
    }

    public function index(): JsonResponse
    {
        $shops = $this->shopRepository
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'name' => $s->name,
                'mobile' => $s->mobile,
                'address' => $s->address,
                'latitude' => $s->latitude,
                'longitude' => $s->longitude,
                'gps_address' => $s->gps_address,
            ]);

        return response()->json(['shops' => $shops]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        $data = $request->validate([
            'name' => 'required|string|max:255',
            'mobile' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'gps_address' => 'nullable|string',
        ]);

        $data['created_by'] = $user->id;
        $data['status'] = 'active';

        $shop = $this->shopRepository->create($data);

        return response()->json(['success' => true, 'shop_id' => $shop->id], 201);
    }
}
