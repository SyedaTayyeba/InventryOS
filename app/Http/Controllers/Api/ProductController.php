<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * GET /api/products
     *
     * Query params:
     *   q               - free text search (name, description, sku, barcode)
     *   category_id     - filter by category
     *   is_active       - "1" / "0"
     *   low_stock_only  - "1" to only return products at/below their threshold
     *   per_page        - default 25, max 100
     */
    public function index(Request $request)
    {
// dd($request->user());
    
        $this->authorize('viewAny', Product::class);

        $perPage = min((int) $request->input('per_page', 25), 100);

        $query = Product::query()
            ->with(['category:id,name', 'defaultSupplier:id,name'])
            ->withSum('stockLevels', 'quantity');

        if ($request->filled('q')) {
            $search = $request->string('q');

            $query->where(function ($q) use ($search) {
                // SKU/barcode use LIKE for exact-prefix lookups (fast, indexed);
                // name/description use the fulltext index for relevance.
                $q->where('sku', 'like', "{$search}%")
                    ->orWhere('barcode', 'like', "{$search}%")
                    ->orWhereFullText(['name', 'description'], (string) $search);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        $products = $query->orderBy('name')->paginate($perPage);

        if ($request->boolean('low_stock_only')) {
            $products->setCollection(
                $products->getCollection()->filter(
                    fn ($p) => (int) ($p->stock_levels_sum_quantity ?? 0) <= $p->low_stock_threshold
                )->values()
            );
        }

        return ProductResource::collection($products);
    }

    public function store(StoreProductRequest $request)
    {
        $product = Product::create($request->validated());

        return ProductResource::make($product->load(['category', 'defaultSupplier']))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product)
    {
        $this->authorize('view', $product);

        $product->loadMissing(['category', 'defaultSupplier', 'variants'])
            ->loadSum('stockLevels', 'quantity');

        return ProductResource::make($product);
    }

    public function update(UpdateProductRequest $request, Product $product)
    {
        $product->update($request->validated());

        return ProductResource::make($product->fresh(['category', 'defaultSupplier']));
    }

    public function destroy(Product $product)
    {
        $this->authorize('delete', $product);

        if ((int) $product->stockLevels()->sum('quantity') > 0) {
            return response()->json([
                'message' => 'Cannot delete a product that still has stock on hand. Adjust stock to zero first.',
            ], 422);
        }

        $product->delete();

        return response()->noContent();
    }

    /**
     * GET /api/products/barcode/{barcode}
     * Used by the barcode-scanning workflow: scan -> instant product + stock lookup.
     */
    public function findByBarcode(Request $request, string $barcode)
    {
        $product = Product::query()
            ->with(['category:id,name'])
            ->withSum('stockLevels', 'quantity')
            ->where('barcode', $barcode)
            ->first();

        if (!$product) {
            return response()->json([
                'message' => "No product found for barcode {$barcode}.",
            ], 404);
        }

        $this->authorize('view', $product);

        return ProductResource::make($product);
    }
}
