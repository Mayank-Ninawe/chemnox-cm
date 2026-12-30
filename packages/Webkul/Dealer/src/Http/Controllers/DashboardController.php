<?php

namespace Webkul\Dealer\Http\Controllers;

use Illuminate\Routing\Controller;

class DashboardController extends Controller
{
    public function index()
    {
        $dealer = auth()->guard('dealer')->user();

        return view('dealer::dashboard', compact('dealer'));
    }
}
