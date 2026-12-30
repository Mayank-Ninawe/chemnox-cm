<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Product\Repositories\ProductRepository;
use Webkul\ProductTraceability\Repositories\ProductBatchRepository;

class ProductController extends Controller
{
    protected $productRepository;

    protected $productBatchRepository;

    public function __construct(ProductRepository $productRepository, ProductBatchRepository $productBatchRepository)
    {
        $this->productRepository = $productRepository;
        $this->productBatchRepository = $productBatchRepository;
    }

    public function index(Request $request): JsonResponse
    {
        $products = $this->productRepository
            ->where('visible_for_sales', true)
            ->orderBy('id', 'desc')
            ->paginate($request->get('per_page', 50));

        return response()->json([
            'products' => $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => $p->price,
                'image' => $p->base_image_url,
                'stock' => $p->inventories?->sum('qty') ?? 0,
                'description' => $p->description,
            ]),
            'total' => $products->total(),
            'page' => $products->currentPage(),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $query = $request->get('q');

        if (! $query) {
            return response()->json(['products' => []]);
        }

        $products = $this->productRepository
            ->where('visible_for_sales', true)
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                    ->orWhere('sku', 'like', "%{$query}%");
            })
            ->limit(20)
            ->get();

        return response()->json([
            'products' => $products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'sku' => $p->sku,
                'price' => $p->price,
                'image' => $p->base_image_url,
                'stock' => $p->inventories?->sum('qty') ?? 0,
            ]),
        ]);
    }

    public function batches($id): JsonResponse
    {
        $batches = $this->productBatchRepository->findByField('product_id', $id);

        return response()->json([
            'batches' => $batches->map(fn ($b) => [
                'id' => $b->id,
                'batch_code' => $b->batch_no,
                'product_name' => $b->product?->name,
                'product_sku' => $b->product?->sku,
                'manufacturer_date' => $b->manufacturer_date?->toDateString(),
                'expiry_date' => $b->expiry_date?->toDateString(),
                'mrp' => $b->metadata['mrp'] ?? null,
                'quantity' => $b->metadata['quantity'] ?? null,
                'status' => $b->metadata['status'] ?? 'active',
            ]),
        ]);
    }
}
