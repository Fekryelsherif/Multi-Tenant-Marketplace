<?php

namespace App\Http\Controllers\Api\SuperAdmin;


use App\Http\Controllers\Controller;
use App\Services\SuperAdminDashboardService;
use Illuminate\Http\Request;


class AdminDashboardController extends Controller
{
    protected SuperAdminDashboardService $service;


    public function __construct(SuperAdminDashboardService $service)
    {
        $this->service = $service;
    }


    public function index(Request $request)
    {
        if ($request->user()->type != 'super_admin') {
            return response()->json(
                ['message' => 'You are not a customer'],
                403);
        }
       return response()->json($this->service->getDashboardData());
    }
}
