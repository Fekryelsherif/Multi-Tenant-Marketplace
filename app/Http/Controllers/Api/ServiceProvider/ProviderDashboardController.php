<?php

namespace App\Http\Controllers\Api\ServiceProvider;

use App\Http\Controllers\Controller;
use App\Services\ServiceProviderDashboardService;
use Illuminate\Http\Request;

class ProviderDashboardController extends Controller
{
    protected ServiceProviderDashboardService $service;

    public function __construct(ServiceProviderDashboardService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        if ($request->user()->type != 'service_provider') {
            return response()->json(
                ['message' => 'You are not a customer'],
                403);
        }
        $providerId = $request->user()->id;
        return response()->json($this->service->getDashboardData($providerId));
    }
}
