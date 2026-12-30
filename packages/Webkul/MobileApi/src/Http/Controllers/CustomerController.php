<?php

namespace Webkul\MobileApi\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Webkul\Customer\Models\Customer;

class CustomerController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $query = $request->input('q');

        if (! $query || strlen(trim($query)) < 2) {
            return response()->json(['customers' => []]);
        }

        $customers = Customer::where('first_name', 'like', "%{$query}%")
            ->orWhere('last_name', 'like', "%{$query}%")
            ->orWhere('email', 'like', "%{$query}%")
            ->orWhere('phone', 'like', "%{$query}%")
            ->limit(20)
            ->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => trim($c->first_name.' '.$c->last_name),
                'email' => $c->email,
                'mobile' => $c->phone,
            ]);

        return response()->json(['customers' => $customers]);
    }
}
