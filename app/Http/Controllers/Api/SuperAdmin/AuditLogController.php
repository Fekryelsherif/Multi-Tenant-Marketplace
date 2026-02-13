<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    protected AuditLogService $service;

    public function __construct(AuditLogService $service)
    {
        $this->service = $service;
    }

    public function index(Request $request)
    {
        if ($request->user()->type !== 'super_admin') {
            abort(403);
        }

        return response()->json(
            $this->service->search($request->only([
                'action',
                'user_id',
                'date_from',
                'date_to',
                'per_page'
            ]))
        );
    }
}