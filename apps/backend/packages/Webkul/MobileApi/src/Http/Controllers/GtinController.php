<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\MobileApi\Models\GtinProduct;
use Webkul\Product\Models\Product;

class GtinController extends Controller
{
    public function show($code): JsonResponse
    {
        $gtin = GtinProduct::where('gtin', $code)->first();

        if (! $gtin) {
            // Fallback: try searching products by SKU
            $product = Product::where('sku', $code)
                ->where('visible_for_sales', true)
                ->first();
            if ($product) {
                return response()->json([
                    'found' => true,
                    'gtin' => $code,
                    'type' => 'SKU',
                    'product' => [
                        'id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'price' => $product->price,
                        'image' => $product->base_image_url,
                        'description' => $product->description,
                    ],
                ]);
            }

            return response()->json(['found' => false, 'message' => 'Product not found']);
        }

        return response()->json([
            'found' => true,
            'gtin' => $gtin->gtin,
            'type' => $gtin->type,
            'product' => [
                'id' => $gtin->product_id,
                'name' => $gtin->product_name,
                'brand' => $gtin->brand,
                'description' => $gtin->description,
                'image' => $gtin->image_url,
                'price' => $gtin->price,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'gtin' => 'required|string|max:50|unique:gtin_products',
            'type' => 'nullable|string',
            'product_id' => 'nullable|exists:products,id',
            'product_name' => 'nullable|string|max:255',
            'brand' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'image_url' => 'nullable|string',
            'price' => 'nullable|numeric',
        ]);

        $gtin = GtinProduct::create($data);

        return response()->json(['success' => true, 'id' => $gtin->id], 201);
    }
}
