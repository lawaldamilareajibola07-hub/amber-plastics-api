<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    // Get all products
    public function index(Request $request)
    {
        $query = Product::with('category')
            ->orderBy('created_at', 'desc');

        // Filter by category
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by status
        if ($request->is_active !== null) {
            $query->where('is_active', $request->is_active);
        }

        // Filter low stock
        if ($request->low_stock) {
            $query->whereColumn(
                'stock_quantity', '<=', 'low_stock_threshold'
            );
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('sku', 'like', '%' . $request->search . '%');
            });
        }

        $products = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data'    => $products,
        ]);
    }

    // Get single product
    public function show($id)
    {
        $product = Product::with('category')->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $product,
        ]);
    }

    // Create product
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id'         => 'required|exists:categories,id',
            'name'                => 'required|string|max:200',
            'description'         => 'nullable|string',
            'price_bronze'        => 'required|numeric|min:0',
            'price_silver'        => 'required|numeric|min:0',
            'price_gold'          => 'required|numeric|min:0',
            'price_platinum'      => 'required|numeric|min:0',
            'stock_quantity'      => 'required|integer|min:0',
            'low_stock_threshold' => 'required|integer|min:1',
            'moq'                 => 'required|integer|min:1',
            'colors'              => 'nullable|array',
            'sizes'               => 'nullable|array',
            'weight'              => 'nullable|string',
            'dimensions'          => 'nullable|string',
            'material'            => 'nullable|string',
            'main_image'          => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'is_active'           => 'boolean',
            'is_featured'         => 'boolean',
            'is_new'              => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Handle image upload
        $mainImagePath = null;
        if ($request->hasFile('main_image')) {
            $mainImagePath = $request->file('main_image')
                ->store('products', 'public');
        }

        $product = Product::create([
            'category_id'         => $request->category_id,
            'name'                => $request->name,
            'description'         => $request->description,
            'price_bronze'        => $request->price_bronze,
            'price_silver'        => $request->price_silver,
            'price_gold'          => $request->price_gold,
            'price_platinum'      => $request->price_platinum,
            'stock_quantity'      => $request->stock_quantity,
            'low_stock_threshold' => $request->low_stock_threshold,
            'moq'                 => $request->moq,
            'colors'              => $request->colors,
            'sizes'               => $request->sizes,
            'weight'              => $request->weight,
            'dimensions'          => $request->dimensions,
            'material'            => $request->material,
            'main_image'          => $mainImagePath,
            'is_active'           => $request->is_active ?? true,
            'is_featured'         => $request->is_featured ?? false,
            'is_new'              => $request->is_new ?? true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully.',
            'data'    => $product->load('category'),
        ], 201);
    }

    // Update product
    public function update(Request $request, $id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'category_id'         => 'sometimes|exists:categories,id',
            'name'                => 'sometimes|string|max:200',
            'description'         => 'nullable|string',
            'price_bronze'        => 'sometimes|numeric|min:0',
            'price_silver'        => 'sometimes|numeric|min:0',
            'price_gold'          => 'sometimes|numeric|min:0',
            'price_platinum'      => 'sometimes|numeric|min:0',
            'stock_quantity'      => 'sometimes|integer|min:0',
            'low_stock_threshold' => 'sometimes|integer|min:1',
            'moq'                 => 'sometimes|integer|min:1',
            'colors'              => 'nullable|array',
            'sizes'               => 'nullable|array',
            'weight'              => 'nullable|string',
            'dimensions'          => 'nullable|string',
            'material'            => 'nullable|string',
            'main_image'          => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'is_active'           => 'boolean',
            'is_featured'         => 'boolean',
            'is_new'              => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        // Handle image upload
        if ($request->hasFile('main_image')) {
            $mainImagePath = $request->file('main_image')
                ->store('products', 'public');
            $product->main_image = $mainImagePath;
        }

        $product->update($request->except(['main_image']));

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully.',
            'data'    => $product->load('category'),
        ]);
    }

    // Delete product
    public function destroy($id)
    {
        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully.',
        ]);
    }

    // Update stock
    public function updateStock(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'quantity' => 'required|integer',
            'action'   => 'required|in:add,subtract,set',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $product = Product::find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        switch ($request->action) {
            case 'add':
                $product->increment('stock_quantity', $request->quantity);
                break;
            case 'subtract':
                if ($product->stock_quantity < $request->quantity) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Insufficient stock. Current stock is ' . $product->stock_quantity . ' units.',
                    ], 400);
                }
                $product->decrement('stock_quantity', $request->quantity);
                break;
            case 'set':
                $product->update(['stock_quantity' => $request->quantity]);
                break;
        }

        return response()->json([
            'success' => true,
            'message' => 'Stock updated successfully.',
            'data'    => [
                'product'        => $product->name,
                'stock_quantity' => $product->fresh()->stock_quantity,
                'is_low_stock'   => $product->fresh()->isLowStock(),
            ],
        ]);
    }

    // Get all categories
    public function categories()
    {
        $categories = Category::withCount('products')
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $categories,
        ]);
    }
}