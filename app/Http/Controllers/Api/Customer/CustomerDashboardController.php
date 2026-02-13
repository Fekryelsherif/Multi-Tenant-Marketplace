<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Services\CustomerDashboardService;
use Illuminate\Http\Request;

class CustomerDashboardController extends Controller
{
    protected CustomerDashboardService $service;

    public function __construct(CustomerDashboardService $service)
    {
        $this->service = $service;
    }



    public function index(Request $request)
    {
         if ($request->user()->type != 'customer') {
            return response()->json(
                ['message' => 'You are not a customer'],
                403);
        }
        $customerId = $request->user()->id;

        return response()->json(
            $this->service->getDashboardData($customerId)
        );
    }
}