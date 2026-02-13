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
        $this->mismatchProfile($request);
        return response()->json([
           'count' => $this->service->unreadCount($request->user()->id)
        ]);
    }


    public function index(Request $request)
    {
       $this->mismatchProfile($request);
       return response()->json($this->service->all($request->user()->id));
    }


    public function unread(Request $request)
    {
        $this->mismatchProfile($request);
        return response()->json($this->service->unread($request->user()->id));
    }


    public function markAsRead(Request $request, string $id)
    {
        $this->mismatchProfile($request);

       return response()->json($this->service->markAsRead($request->user()->id, $id));
    }


    public function markAllAsRead(Request $request)
    {
        $this->mismatchProfile($request);

        return response()->json([
           'success' => true
        ]);
    }

     public function mismatchProfile(Request $request){
        if($request->user()->type != 'tenant_admin'){
            return response()->json([
                'message' => 'Only tenant admins can mark offline payments as paid'
            ], 403);
        }

            $tenant = Tenant::find($request->user()->tenant_id);

            if (!$tenant) {
                abort(403, 'Tenant not found');
            }

            if ($tenant->domain !== $request->getHost()) {
                abort(403, 'Tenant domain mismatch');
            }
    }
}