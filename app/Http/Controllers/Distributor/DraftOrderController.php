<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\DraftOrder;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Facades\Excel;

class DraftOrderController extends Controller
{
    // Get all drafts
    public function index(Request $request)
    {
        $drafts = DraftOrder::where('user_id', $request->user()->id)
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $drafts,
        ]);
    }

    // Save current cart as draft
    public function saveFromCart(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user      = $request->user();
        $cartItems = Cart::with('product')
            ->where('user_id', $user->id)
            ->get();

        if ($cartItems->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Your cart is empty.',
            ], 400);
        }

        // Format cart items for draft
        $items = $cartItems->map(function ($item) {
            return [
                'product_id'   => $item->product_id,
                'product_name' => $item->product->name,
                'product_sku'  => $item->product->sku,
                'quantity'     => $item->quantity,
                'color'        => $item->color,
                'unit_price'   => $item->unit_price,
                'subtotal'     => $item->subtotal,
                'notes'        => $item->notes,
            ];
        })->toArray();

        $draft = DraftOrder::create([
            'user_id'         => $user->id,
            'name'            => $request->name ?? 'Draft - ' . now()->format('M d, Y H:i'),
            'items'           => $items,
            'estimated_total' => $cartItems->sum('subtotal'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Order saved as draft successfully.',
            'data'    => $draft,
        ], 201);
    }

    // Save manual draft
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'                       => 'nullable|string|max:100',
            'items'                      => 'required|array|min:1',
            'items.*.product_id'         => 'required|exists:products,id',
            'items.*.quantity'           => 'required|integer|min:1',
            'items.*.color'              => 'nullable|string',
            'delivery_details'           => 'nullable|array',
            'payment_method'             => 'nullable|string',
            'notes'                      => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user  = $request->user();
        $tier  = $user->distributor->tier ?? 'bronze';
        $total = 0;

        $formattedItems = [];
        foreach ($request->items as $item) {
            $product = Product::find($item['product_id']);
            $price   = $product->getPriceForTier($tier);
            $subtotal = $price * $item['quantity'];
            $total   += $subtotal;

            $formattedItems[] = [
                'product_id'   => $product->id,
                'product_name' => $product->name,
                'product_sku'  => $product->sku,
                'quantity'     => $item['quantity'],
                'color'        => $item['color'] ?? null,
                'unit_price'   => $price,
                'subtotal'     => $subtotal,
            ];
        }

        $draft = DraftOrder::create([
            'user_id'          => $user->id,
            'name'             => $request->name ?? 'Draft - ' . now()->format('M d, Y H:i'),
            'items'            => $formattedItems,
            'delivery_details' => $request->delivery_details,
            'payment_method'   => $request->payment_method,
            'estimated_total'  => $total,
            'notes'            => $request->notes,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Draft order saved successfully.',
            'data'    => $draft,
        ], 201);
    }

    // Load draft into cart
    public function loadToCart(Request $request, $id)
    {
        $user  = $request->user();
        $draft = DraftOrder::where('id', $id)
            ->where('user_id', $user->id)
            ->first();

        if (!$draft) {
            return response()->json([
                'success' => false,
                'message' => 'Draft not found.',
            ], 404);
        }

        $tier   = $user->distributor->tier ?? 'bronze';
        $added  = [];
        $failed = [];

        foreach ($draft->items as $item) {
            $product = Product::find($item['product_id']);

            if (!$product || !$product->is_active) {
                $failed[] = $item['product_name'] . ' (no longer available)';
                continue;
            }

            if ($product->stock_quantity < $item['quantity']) {
                $failed[] = $item['product_name'] . ' (insufficient stock)';
                continue;
            }

            $unitPrice = $product->getPriceForTier($tier);

            // Check if already in cart
            $existing = Cart::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existing) {
                $existing->update([
                    'quantity' => $existing->quantity + $item['quantity'],
                    'subtotal' => $unitPrice * ($existing->quantity + $item['quantity']),
                ]);
            } else {
                Cart::create([
                    'user_id'    => $user->id,
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'color'      => $item['color'] ?? null,
                    'unit_price' => $unitPrice,
                    'subtotal'   => $unitPrice * $item['quantity'],
                ]);
            }

            $added[] = $item['product_name'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Draft loaded into cart.',
            'data'    => [
                'added'  => $added,
                'failed' => $failed,
            ],
        ]);
    }

    // Update draft
    public function update(Request $request, $id)
    {
        $draft = DraftOrder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$draft) {
            return response()->json([
                'success' => false,
                'message' => 'Draft not found.',
            ], 404);
        }

        $draft->update($request->only([
            'name', 'items', 'delivery_details',
            'payment_method', 'notes', 'estimated_total',
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Draft updated successfully.',
            'data'    => $draft->fresh(),
        ]);
    }

    // Delete draft
    public function destroy(Request $request, $id)
    {
        $draft = DraftOrder::where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (!$draft) {
            return response()->json([
                'success' => false,
                'message' => 'Draft not found.',
            ], 404);
        }

        $draft->delete();

        return response()->json([
            'success' => true,
            'message' => 'Draft deleted.',
        ]);
    }

    // Bulk order via Excel upload
    public function bulkUpload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Please upload a valid Excel or CSV file.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $user = $request->user();
        $tier = $user->distributor->tier ?? 'bronze';

        // Read the file
        $file = $request->file('file');
        $data = array_map('str_getcsv', file($file->getPathname()));

        // Remove header row
        $headers = array_shift($data);

        $added  = [];
        $errors = [];

        foreach ($data as $index => $row) {
            $rowNum = $index + 2; // Account for header row

            // Expected columns: SKU, Quantity, Color (optional)
            if (count($row) < 2) {
                $errors[] = "Row {$rowNum}: Missing required columns (SKU and Quantity required)";
                continue;
            }

            $sku      = trim($row[0]);
            $quantity = (int) trim($row[1]);
            $color    = isset($row[2]) ? trim($row[2]) : null;

            if (empty($sku)) {
                $errors[] = "Row {$rowNum}: SKU is empty";
                continue;
            }

            if ($quantity < 1) {
                $errors[] = "Row {$rowNum}: Invalid quantity for SKU {$sku}";
                continue;
            }

            // Find product by SKU
            $product = Product::where('sku', $sku)
                ->where('is_active', true)
                ->first();

            if (!$product) {
                $errors[] = "Row {$rowNum}: Product with SKU {$sku} not found";
                continue;
            }

            // Check MOQ
            if ($quantity < $product->moq) {
                $errors[] = "Row {$rowNum}: Minimum order quantity for {$product->name} is {$product->moq} units";
                continue;
            }

            // Check stock
            if ($product->stock_quantity < $quantity) {
                $errors[] = "Row {$rowNum}: Insufficient stock for {$product->name}. Available: {$product->stock_quantity}";
                continue;
            }

            $unitPrice = $product->getPriceForTier($tier);

            // Add to cart or update existing
            $existing = Cart::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->first();

            if ($existing) {
                $newQty = $existing->quantity + $quantity;
                $existing->update([
                    'quantity' => $newQty,
                    'subtotal' => $unitPrice * $newQty,
                ]);
            } else {
                Cart::create([
                    'user_id'    => $user->id,
                    'product_id' => $product->id,
                    'quantity'   => $quantity,
                    'color'      => $color,
                    'unit_price' => $unitPrice,
                    'subtotal'   => $unitPrice * $quantity,
                ]);
            }

            $added[] = [
                'sku'      => $sku,
                'product'  => $product->name,
                'quantity' => $quantity,
                'price'    => number_format($unitPrice, 2),
            ];
        }

        return response()->json([
            'success'     => true,
            'message'     => count($added) . ' product(s) added to cart from Excel file.',
            'data'        => [
                'added'       => $added,
                'errors'      => $errors,
                'total_added' => count($added),
                'total_errors'=> count($errors),
            ],
        ]);
    }

    // Download Excel template
    public function downloadTemplate()
    {
        $templateContent = "SKU,Quantity,Color\n";
        $templateContent .= "AMP-XXXXXXXX,100,Red\n";
        $templateContent .= "AMP-YYYYYYYY,50,Blue\n";

        return response($templateContent, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="amber-bulk-order-template.csv"',
        ]);
    }
}