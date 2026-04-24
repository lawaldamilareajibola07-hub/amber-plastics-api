<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductionRequest;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\RawMaterial;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProcurementController extends Controller
{
    // ── RAW MATERIALS ──────────────────────────────────────────

    public function getMaterials()
    {
        $materials = RawMaterial::orderBy('name')->get();

        return response()->json([
            'success' => true,
            'data'    => $materials,
        ]);
    }

    public function storeMaterial(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'                => 'required|string',
            'description'         => 'nullable|string',
            'unit'                => 'required|string',
            'quantity_in_stock'   => 'required|numeric|min:0',
            'low_stock_threshold' => 'required|numeric|min:1',
            'unit_cost'           => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $material = RawMaterial::create($request->all());
        $material->updateStatus();

        return response()->json([
            'success' => true,
            'message' => 'Raw material added successfully.',
            'data'    => $material,
        ], 201);
    }

    public function updateMaterialStock(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'quantity' => 'required|numeric',
            'action'   => 'required|in:add,subtract,set',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $material = RawMaterial::find($id);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Raw material not found.',
            ], 404);
        }

        switch ($request->action) {
            case 'add':
                $material->increment('quantity_in_stock', $request->quantity);
                break;
            case 'subtract':
                if ($material->quantity_in_stock < $request->quantity) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient stock.',
                    ], 400);
                }
                $material->decrement('quantity_in_stock', $request->quantity);
                break;
            case 'set':
                $material->update(['quantity_in_stock' => $request->quantity]);
                break;
        }

        $material->fresh()->updateStatus();

        return response()->json([
            'success' => true,
            'message' => 'Stock updated successfully.',
            'data'    => $material->fresh(),
        ]);
    }

    public function getLowStockMaterials()
    {
        $materials = RawMaterial::whereIn('status', [
            'low_stock',
            'out_of_stock'
        ])->get();

        return response()->json([
            'success' => true,
            'count'   => $materials->count(),
            'data'    => $materials,
        ]);
    }

    // ── SUPPLIERS ──────────────────────────────────────────────

    public function getSuppliers()
    {
        $suppliers = Supplier::where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $suppliers,
        ]);
    }

    public function storeSupplier(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string',
            'contact_person' => 'required|string',
            'phone'          => 'required|string',
            'email'          => 'nullable|email',
            'address'        => 'nullable|string',
            'state'          => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Supplier added successfully.',
            'data'    => $supplier,
        ], 201);
    }

    public function rateSupplier(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|numeric|min:1|max:5',
            'notes'  => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $supplier = Supplier::find($id);

        if (!$supplier) {
            return response()->json([
                'success' => false,
                'message' => 'Supplier not found.',
            ], 404);
        }

        $supplier->update([
            'rating' => $request->rating,
            'notes'  => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Supplier rated successfully.',
            'data'    => $supplier,
        ]);
    }

    // ── PURCHASE ORDERS ────────────────────────────────────────

    public function getPurchaseOrders(Request $request)
    {
        $query = PurchaseOrder::with([
            'supplier',
            'createdBy',
            'items.rawMaterial',
        ])->orderBy('created_at', 'desc');

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $orders,
        ]);
    }

    public function createPurchaseOrder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'supplier_id'              => 'required|exists:suppliers,id',
            'production_request_id'    => 'nullable|exists:production_requests,id',
            'expected_delivery_date'   => 'required|date|after:today',
            'notes'                    => 'nullable|string',
            'items'                    => 'required|array|min:1',
            'items.*.raw_material_id'  => 'required|exists:raw_materials,id',
            'items.*.quantity'         => 'required|numeric|min:1',
            'items.*.unit_cost'        => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Calculate total
            $totalAmount = 0;
            foreach ($request->items as $item) {
                $totalAmount += $item['quantity'] * $item['unit_cost'];
            }

            // Create PO
            $po = PurchaseOrder::create([
                'supplier_id'            => $request->supplier_id,
                'created_by'             => $request->user()->id,
                'production_request_id'  => $request->production_request_id,
                'status'                 => 'sent',
                'total_amount'           => $totalAmount,
                'expected_delivery_date' => $request->expected_delivery_date,
                'notes'                  => $request->notes,
            ]);

            // Create PO items
            foreach ($request->items as $item) {
                $material = RawMaterial::find($item['raw_material_id']);

                PurchaseOrderItem::create([
                    'purchase_order_id' => $po->id,
                    'raw_material_id'   => $item['raw_material_id'],
                    'material_name'     => $material->name,
                    'quantity'          => $item['quantity'],
                    'unit'              => $material->unit,
                    'unit_cost'         => $item['unit_cost'],
                    'subtotal'          => $item['quantity'] * $item['unit_cost'],
                ]);
            }

            // Update supplier order count
            Supplier::find($request->supplier_id)
                ->increment('total_orders');

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Purchase order created and sent to supplier.',
                'data'    => $po->load(['supplier', 'items.rawMaterial']),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            return response()->json([
                'success' => false,
                'message' => 'Failed to create purchase order.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    public function updatePOStatus(Request $request, $poNumber)
    {
        $validator = Validator::make($request->all(), [
            'status'           => 'required|in:acknowledged,delivered,cancelled',
            'receipt_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $po = PurchaseOrder::where('po_number', $poNumber)->first();

        if (!$po) {
            return response()->json([
                'success' => false,
                'message' => 'Purchase order not found.',
            ], 404);
        }

        $updateData = ['status' => $request->status];

        // Handle receipt upload
        if ($request->hasFile('receipt_document')) {
            $updateData['receipt_document'] = $request->file('receipt_document')
                ->store('receipts', 'public');
        }

        // When delivered — update stock and notify production
        if ($request->status === 'delivered') {
            $updateData['delivered_at'] = now();

            foreach ($po->items as $item) {
                $item->rawMaterial->increment(
                    'quantity_in_stock',
                    $item->quantity
                );
                $item->rawMaterial->fresh()->updateStatus();
            }

            // Mark material as ready on production request
            if ($po->production_request_id) {
                ProductionRequest::find($po->production_request_id)
                    ->update(['material_status' => 'ready']);
            }
        }

        $po->update($updateData);

        return response()->json([
            'success' => true,
            'message' => 'Purchase order updated to ' . $request->status . ' successfully.',
            'data'    => $po->fresh()->load(['supplier', 'items.rawMaterial']),
        ]);
    }

    // Stats
    public function stats()
    {
        return response()->json([
            'success' => true,
            'data'    => [
                'total_materials'      => RawMaterial::count(),
                'low_stock_materials'  => RawMaterial::where('status', 'low_stock')->count(),
                'out_of_stock'         => RawMaterial::where('status', 'out_of_stock')->count(),
                'total_suppliers'      => Supplier::where('is_active', true)->count(),
                'total_purchase_orders'=> PurchaseOrder::count(),
                'pending_pos'          => PurchaseOrder::where('status', 'sent')->count(),
                'delivered_pos'        => PurchaseOrder::where('status', 'delivered')->count(),
            ],
        ]);
    }
}