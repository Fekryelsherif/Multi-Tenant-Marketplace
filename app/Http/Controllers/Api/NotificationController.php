<?php


namespace App\Http\Controllers\Api;


use App\Http\Controllers\Controller;
use App\Models\Tenant;
use App\Services\NotificationService;
use Illuminate\Http\Request;


class NotificationController extends Controller
{
    protected NotificationService $service;


    public function __construct(NotificationService $service)
    {
       $this->service = $service;
    }


    public function unreadCount(Request $request)
    {
        return response()->json([
           'count' => $this->service->unreadCount($request->user()->id)
        ]);
    }


    public function index(Request $request)
    {
       return response()->json($this->service->all($request->user()->id));
    }


    public function unread(Request $request)
    {
        return response()->json($this->service->unread($request->user()->id));
    }


    public function markAsRead(Request $request, string $id)
    {

       return response()->json($this->service->markAsRead($request->user()->id, $id));
    }


    public function markAllAsRead(Request $request)
    {

        $this->service->markAllAsRead($request->user()->id); return response()->json(['success' => true]);
    }
}