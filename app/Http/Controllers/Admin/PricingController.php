<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Bundle;
use App\Models\Discount;
use App\Models\FlashSale;
use App\Models\Product;
use App\Models\VolumeDiscount;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class PricingController extends Controller
{
    // ── DISCOUNT CODES ─────────────────────────────────────────

    public function getDiscounts()
    {
        $discounts = Discount::orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $discounts,
        ]);
    }

    public function createDiscount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'              => 'required|string',
            'code'              => 'nullable|string|unique:discounts,code',
            'type'              => 'required|in:percentage,fixed,free_delivery',
            'value'             => 'required|numeric|min:0',
            'minimum_order'     => 'nullable|numeric|min:0',
            'maximum_discount'  => 'nullable|numeric|min:0',
            'usage_limit'       => 'nullable|integer|min:1',
            'per_user_limit'    => 'nullable|integer|min:1',
            'first_order_only'  => 'boolean',
            'applicable_tiers'  => 'nullable|array',
            'starts_at'         => 'nullable|date',
            'expires_at'        => 'nullable|date|after:starts_at',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $discount = Discount::create([
            'name'             => $request->name,
            'code'             => $request->code ?? strtoupper(Str::random(8)),
            'description'      => $request->description,
            'type'             => $request->type,
            'value'            => $request->value,
            'minimum_order'    => $request->minimum_order ?? 0,
            'maximum_discount' => $request->maximum_discount,
            'usage_limit'      => $request->usage_limit,
            'per_user_limit'   => $request->per_user_limit ?? 1,
            'first_order_only' => $request->first_order_only ?? false,
            'applicable_tiers' => $request->applicable_tiers,
            'starts_at'        => $request->starts_at,
            'expires_at'       => $request->expires_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Discount code created successfully.',
            'data'    => $discount,
        ], 201);
    }

    public function deleteDiscount($id)
    {
        $discount = Discount::find($id);

        if (!$discount) {
            return response()->json([
                'success' => false,
                'message' => 'Discount not found.',
            ], 404);
        }

        $discount->delete();

        return response()->json([
            'success' => true,
            'message' => 'Discount deleted successfully.',
        ]);
    }

    // ── FLASH SALES ────────────────────────────────────────────

    public function getFlashSales()
    {
        $sales = FlashSale::with('product')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $sales,
        ]);
    }

    public function createFlashSale(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'                => 'required|string',
            'product_id'          => 'required|exists:products,id',
            'discount_percentage' => 'required|numeric|min:1|max:100',
            'stock_limit'         => 'nullable|integer|min:1',
            'starts_at'           => 'required|date',
            'ends_at'             => 'required|date|after:starts_at',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $product    = Product::find($request->product_id);
        $discount   = $request->discount_percentage / 100;

        $flashSale = FlashSale::create([
            'name'                    => $request->name,
            'description'             => $request->description,
            'product_id'              => $request->product_id,
            'discount_percentage'     => $request->discount_percentage,
            'original_price_bronze'   => $product->price_bronze,
            'sale_price_bronze'       => $product->price_bronze * (1 - $discount),
            'original_price_silver'   => $product->price_silver,
            'sale_price_silver'       => $product->price_silver * (1 - $discount),
            'original_price_gold'     => $product->price_gold,
            'sale_price_gold'         => $product->price_gold * (1 - $discount),
            'original_price_platinum' => $product->price_platinum,
            'sale_price_platinum'     => $product->price_platinum * (1 - $discount),
            'stock_limit'             => $request->stock_limit,
            'starts_at'               => $request->starts_at,
            'ends_at'                 => $request->ends_at,
        ]);

        // Notify all distributors
        NotificationService::sendToAllDistributors(
            'Flash Sale Started!',
            "Flash sale on {$product->name} — {$request->discount_percentage}% off! Hurry, limited time only.",
            'flash_sale'
        );

        return response()->json([
            'success' => true,
            'message' => 'Flash sale created successfully.',
            'data'    => $flashSale->load('product'),
        ], 201);
    }

    // ── VOLUME DISCOUNTS ───────────────────────────────────────

    public function getVolumeDiscounts($productId)
    {
        $discounts = VolumeDiscount::where('product_id', $productId)
            ->orderBy('min_quantity')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $discounts,
        ]);
    }

    public function createVolumeDiscount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id'          => 'required|exists:products,id',
            'min_quantity'        => 'required|integer|min:1',
            'max_quantity'        => 'nullable|integer|gt:min_quantity',
            'discount_percentage' => 'required|numeric|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $volumeDiscount = VolumeDiscount::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Volume discount created successfully.',
            'data'    => $volumeDiscount,
        ], 201);
    }

    // ── BUNDLES ────────────────────────────────────────────────

    public function getBundles()
    {
        $bundles = Bundle::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $bundles,
        ]);
    }

    public function createBundle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'         => 'required|string',
            'products'     => 'required|array|min:2',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity'   => 'required|integer|min:1',
            'bundle_price' => 'required|numeric|min:0',
            'expires_at'   => 'nullable|date|after:today',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Calculate original price
        $originalPrice = 0;
        foreach ($request->products as $item) {
            $product        = Product::find($item['product_id']);
            $originalPrice += $product->price_bronze * $item['quantity'];
        }

        $savings = $originalPrice - $request->bundle_price;

        $bundle = Bundle::create([
            'name'           => $request->name,
            'description'    => $request->description,
            'products'       => $request->products,
            'bundle_price'   => $request->bundle_price,
            'original_price' => $originalPrice,
            'savings'        => $savings,
            'expires_at'     => $request->expires_at,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bundle created successfully.',
            'data'    => $bundle,
        ], 201);
    }
}