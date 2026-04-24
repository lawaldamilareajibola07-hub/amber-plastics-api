<?php

namespace App\Http\Controllers\Distributor;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    // Get all products for distributor
    public function index(Request $request)
    {
        // Get distributor tier
        $tier = $request->user()->distributor->tier ?? 'bronze';

        $query = Product::with('category')
            ->where('is_active', true)
            ->orderBy('created_at', 'desc');

        // Filter by category
        if ($request->category_id) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by availability
        if ($request->in_stock) {
            $query->where('stock_quantity', '>', 0);
        }

        // Filter featured
        if ($request->featured) {
            $query->where('is_featured', true);
        }

        // Filter new arrivals
        if ($request->new_arrivals) {
            $query->where('is_new', true);
        }

        // Search
        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%')
                  ->orWhereHas('category', function ($q) use ($request) {
                      $q->where('name', 'like', '%' . $request->search . '%');
                  });
            });
        }

        $products = $query->paginate(20);

        // Format products with tier pricing
        $formattedProducts = $products->through(function ($product) use ($tier) {
            return $this->formatProduct($product, $tier);
        });

        return response()->json([
            'success' => true,
            'tier'    => $tier,
            'data'    => $formattedProducts,
        ]);
    }

    // Get single product
    public function show(Request $request, $id)
    {
        $tier = $request->user()->distributor->tier ?? 'bronze';

        $product = Product::with('category')
            ->where('is_active', true)
            ->find($id);

        if (!$product) {
            return response()->json([
                'success' => false,
                'message' => 'Product not found.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data'    => $this->formatProduct($product, $tier),
        ]);
    }

    // Get all categories
    public function categories()
    {
        $categories = Category::where('is_active', true)
            ->withCount(['products' => function ($q) {
                $q->where('is_active', true);
            }])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $categories,
        ]);
    }

    // Get featured products
    public function featured(Request $request)
    {
        $tier = $request->user()->distributor->tier ?? 'bronze';

        $products = Product::with('category')
            ->where('is_active', true)
            ->where('is_featured', true)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $formatted = $products->map(function ($product) use ($tier) {
            return $this->formatProduct($product, $tier);
        });

        return response()->json([
            'success' => true,
            'data'    => $formatted,
        ]);
    }

    // Get new arrivals
    public function newArrivals(Request $request)
    {
        $tier = $request->user()->distributor->tier ?? 'bronze';

        $products = Product::with('category')
            ->where('is_active', true)
            ->where('is_new', true)
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        $formatted = $products->map(function ($product) use ($tier) {
            return $this->formatProduct($product, $tier);
        });

        return response()->json([
            'success' => true,
            'data'    => $formatted,
        ]);
    }

    // Format product with tier pricing
    private function formatProduct(Product $product, string $tier): array
    {
        return [
            'id'              => $product->id,
            'name'            => $product->name,
            'slug'            => $product->slug,
            'sku'             => $product->sku,
            'description'     => $product->description,
            'category'        => $product->category->name,
            'category_id'     => $product->category_id,
            'price'           => $product->getPriceForTier($tier),
            'tier'            => $tier,
            'moq'             => $product->moq,
            'stock_quantity'  => $product->stock_quantity,
            'in_stock'        => $product->isInStock(),
            'is_low_stock'    => $product->isLowStock(),
            'colors'          => $product->colors,
            'sizes'           => $product->sizes,
            'weight'          => $product->weight,
            'dimensions'      => $product->dimensions,
            'material'        => $product->material,
            'main_image'      => $product->main_image
                ? asset('storage/' . $product->main_image)
                : null,
            'gallery_images'  => $product->gallery_images,
            'is_featured'     => $product->is_featured,
            'is_new'          => $product->is_new,
        ];
    }
}