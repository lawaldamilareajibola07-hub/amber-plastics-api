<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductionRequestController extends Controller
{
    // Get all production requests
    public function index(Request $request)
    {
        $query = ProductionRequest::with([
            'product',
            'order',
            'createdBy',
            'assignedTo',
        ])->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->status) {
            $query->where('status', $request->status);
        }

        // Filter by priority
        if ($request->priority) {
            $query->where('priority', $request->priority);
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('request_number', 'like', '%' . $request->search . '%')
                  ->orWhere('product_name', 'like', '%' . $request->search . '%');
            });
        }

        $requests = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $requests,
        ]);
    }

    // Get single production request
    public function show($requestNumber)
    {
        $productionRequest = ProductionRequest::with([
            'product',
            'order.distributor',
            'createdBy',
            'assignedTo',
        ])->where('request_number', $requestNumber)->first();

        if (!$productionRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Production request not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $productionRequest,
        ]);
    }

    // Create production request manually
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id'               => 'required|exists:products,id',
            'quantity'                 => 'required|integer|min:1',
            'color'                    => 'nullable|string',
            'size'                     => 'nullable|string',
            'priority'                 => 'required|in:normal,urgent,critical',
            'expected_completion_date' => 'required|date|after:today',
            'sales_notes'              => 'nullable|string',
            'assigned_to'              => 'nullable|exists:users,id',
            'order_id'                 => 'nullable|exists:orders,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $product = Product::find($request->product_id);

        $productionRequest = ProductionRequest::create([
            'order_id'                 => $request->order_id,
            'created_by'               => $request->user()->id,
            'assigned_to'              => $request->assigned_to,
            'product_id'               => $request->product_id,
            'product_name'             => $product->name,
            'quantity'                 => $request->quantity,
            'color'                    => $request->color,
            'size'                     => $request->size,
            'priority'                 => $request->priority,
            'expected_completion_date' => $request->expected_completion_date,
            'sales_notes'              => $request->sales_notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Production request created successfully.',
            'data'    => $productionRequest->load([
                'product', 'createdBy', 'assignedTo'
            ]),
        ], 201);
    }

    // Send production request from an order
    public function sendFromOrder(Request $request, $orderNumber)
    {
        $validator = Validator::make($request->all(), [
            'priority'                 => 'required|in:normal,urgent,critical',
            'expected_completion_date' => 'required|date|after:today',
            'sales_notes'              => 'nullable|string',
            'assigned_to'              => 'nullable|exists:users,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $order = Order::with('items.product')
            ->where('order_number', $orderNumber)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found.',
            ], 404);
        }

        $created = [];

        // Create a production request for each order item
        foreach ($order->items as $item) {
            $productionRequest = ProductionRequest::create([
                'order_id'                 => $order->id,
                'created_by'               => $request->user()->id,
                'assigned_to'              => $request->assigned_to,
                'product_id'               => $item->product_id,
                'product_name'             => $item->product_name,
                'quantity'                 => $item->quantity,
                'color'                    => $item->color,
                'size'                     => $item->size,
                'priority'                 => $request->priority,
                'expected_completion_date' => $request->expected_completion_date,
                'sales_notes'              => $request->sales_notes,
            ]);

            $created[] = $productionRequest->request_number;
        }

        return response()->json([
            'success'  => true,
            'message'  => count($created) . ' production request(s) sent to production team.',
            'data'     => [
                'order_number'       => $orderNumber,
                'requests_created'   => $created,
            ],
        ], 201);
    }

    // Update status (Production Manager & Factory Floor)
    public function updateStatus(Request $request, $requestNumber)
    {
        $validator = Validator::make($request->all(), [
            'status'             => 'required|in:in_production,completed,ready_for_dispatch',
            'production_notes'   => 'nullable|string',
            'batch_number'       => 'nullable|string',
            'quality_check'      => 'nullable|in:passed,failed',
            'quality_notes'      => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $productionRequest = ProductionRequest::where(
            'request_number', $requestNumber
        )->first();

        if (!$productionRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Production request not found.',
            ], 404);
        }

        $updateData = [
            'status'           => $request->status,
            'production_notes' => $request->production_notes,
        ];

        // Add batch number when in production
        if ($request->status === 'in_production' && $request->batch_number) {
            $updateData['batch_number'] = $request->batch_number;
        }

        // Add quality check when completed
        if ($request->status === 'completed') {
            $updateData['completed_at']   = now();
            $updateData['quality_check']  = $request->quality_check;
            $updateData['quality_notes']  = $request->quality_notes;
        }

        // Set ready_at when ready for dispatch
        if ($request->status === 'ready_for_dispatch') {
            $updateData['ready_at'] = now();
        }

        $productionRequest->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Production request updated to ' . $request->status . ' successfully.',
            'data'    => $productionRequest->fresh()->load([
                'product', 'createdBy', 'assignedTo'
            ]),
        ]);
    }

    // Request materials from procurement
    public function requestMaterials(Request $request, $requestNumber)
    {
        $validator = Validator::make($request->all(), [
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $productionRequest = ProductionRequest::where(
            'request_number', $requestNumber
        )->first();

        if (!$productionRequest) {
            return response()->json([
                'success' => false,
                'message' => 'Production request not found.',
            ], 404);
        }

        $productionRequest->update([
            'material_status'  => 'requested',
            'production_notes' => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Material request sent to Procurement team successfully.',
            'data'    => [
                'request_number'  => $productionRequest->request_number,
                'product_name'    => $productionRequest->product_name,
                'quantity'        => $productionRequest->quantity,
                'material_status' => $productionRequest->material_status,
            ],
        ]);
    }

    // Get pending requests count
    public function stats()
    {
        $stats = [
            'total'              => ProductionRequest::count(),
            'pending'            => ProductionRequest::where('status', 'pending')->count(),
            'in_production'      => ProductionRequest::where('status', 'in_production')->count(),
            'completed'          => ProductionRequest::where('status', 'completed')->count(),
            'ready_for_dispatch' => ProductionRequest::where('status', 'ready_for_dispatch')->count(),
            'urgent'             => ProductionRequest::where('priority', 'urgent')->count(),
            'critical'           => ProductionRequest::where('priority', 'critical')->count(),
            'material_requested' => ProductionRequest::where('material_status', 'requested')->count(),
        ];

        return response()->json([
            'success' => true,
            'data'    => $stats,
        ]);
    }
}