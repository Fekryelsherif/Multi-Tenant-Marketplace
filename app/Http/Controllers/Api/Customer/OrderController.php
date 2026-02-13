<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Service;
use App\Models\Tenant;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Services\OrderService;
use App\Services\RefundService;
use App\Traits\ResolvesTenantId;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use ResolvesTenantId;
    public function __construct(
        protected OrderService $orders,
        protected OrderRepositoryInterface $orderRepo,
        protected RefundService $refundService
        ) {}

    public function index(Request $request)
    {
        if ($request->user()->type == 'super_admin') {
           return $this->orders->getAll($request->all());
        }


        if ($request->user()->type == 'tenant_admin' ) {
            return $this->orders->getAll($request->all())->where('tenant_id', $request->user()->tenant_id)  ;
        }

        if ($request->user()->type == 'service_provider' ) {
            return $this->orders->getAll($request->all())->where('provider_id', $request->user()->id)  ;
        }

        if ($request->user()->type == 'customer' ) {
            return $this->orders->getAll($request->all())->where('customer_id', $request->user()->id)  ;
        }
   }
    public function myOrders(Request $request)
    {
        return $this->orders->myOrders($request->user()->id, $request->all());
    }

   public function show($id)
{
    $user = auth()->user();
    $order = $this->orders->getById($id);

    if ($user->type === 'super_admin') {
        return response()->json($order);
    }

    if ($user->type === 'tenant_admin') {
        if ($order->tenant_id !== $user->tenant_id) {
            abort(403, "You don't have permission to view this order.");
        }
        return response()->json($order);
    }

    if ($user->type === 'service_provider') {
        if ($order->provider_id !== $user->id) {
            abort(403, "You don't have permission to view this order.");
        }
        return response()->json($order);
    }

    if ($user->type === 'customer') {
        if ($order->customer_id !== $user->id) {
            abort(403, "You don't have permission to view this order.");
        }
        return response()->json($order);
    }
}


    public function store(Request $request)
    {
        $this->resolveTenantIdForStore($request);

        $validated = $request->validate([
            'service_id'     => 'required|exists:services,id',
            'notes'          => 'nullable|string',
            'payment_method' => 'required|in:stripe,offline',
            'quantity'       => 'nullable|integer|min:1',

        ]);
        $this->authorize('create', Order::class);

        $user = $request->user();

        if (!$request->filled('service_id')) {
                return response()->json(['message' => 'service_id is required'], 422);
        }

            if ($user->type != 'super_admin') {
                $service = Service::find($request->service_id);
                if (!$service || $service->tenant_id !== $user->tenant_id) {
                    return response()->json(['message' => 'Service not found'], 403);
                }
            }



        $payload = [
            'id' => $request->id,
            'tenant_id' => $service->tenant_id,
            'customer_id' => $request->user()->id,
            'service_id' => $service->id,
            'provider_id' => $service->provider_id,
            'base_price' => $service->price,
            'quantity'      => $validated['quantity'] ?? 1,
            'commission' => $service->commission,
            'vat'      => $service->vat,
            'discount' => $validated['discount'] ?? 0,
            'total_amount' => $service->total_amount,
            'notes' => $validated['notes'] ?? null,
            'payment_method' => $validated['payment_method'] ?? 'stripe',
            'payment_status' => 'unpaid',
        ];



        $order = $this->orders->createOrder($payload);

        return response()->json(['message' => 'Order created successfully.', 'data' => $order], 201);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string',
            'quantity' => 'nullable|integer|min:1',
            'payment_method' => 'nullable|in:stripe,offline',
            //'status' => 'nullable|string|in:pending,paid,cancelled,refund_requested,refunded',
        ]);

        return $this->orders->updateOrder($id, $validated);
    }

    public function destroy($id)
    {
        $this->orders->deleteOrder($id);
        return response()->json(['message' => 'Order deleted']);
    }




   public function requestRefund(Request $request, int $orderId)
    {
        $order = $this->orderRepo->find($orderId);
        if (!$order) abort(404);
        $this->authorize('requestRefund', $order);
        $payload = $request->validate([
            'reason' => 'nullable|string|max:500'
        ]);
        $order = $this->refundService->requestRefund($order, $request->user()->id, $payload);
        return response()->json(['message'=>'Refund requested','data'=>$order]);
    }

  public function approveRefund(Request $request, int $orderId)
{
    $user = $request->user();

    if ($user->type === 'tenant_admin') {
        $tenant = Tenant::find($user->tenant_id);

        if (!$tenant) {
            abort(403, 'Tenant not found');
        }

        if ($tenant->domain !== $request->getHost()) {
            abort(403, 'Tenant domain mismatch');
        }
    }

    $order = $this->orderRepo->find($orderId);
    if (!$order) abort(404);

    $this->authorize('processRefund', $order);

    $order = $this->refundService->processRefund($order, $user->id);

    return response()->json([
        'message' => 'Refund processed',
        'data' => $order
    ]);
}

}