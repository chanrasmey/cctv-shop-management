<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::with([
            'category',
            'brand',
            'unit',
            'supplier',
        ]);

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('sku', 'like', "%{$request->search}%")
                    ->orWhere('barcode', 'like', "%{$request->search}%")
                    ->orWhere('product_name', 'like', "%{$request->search}%");
            });
        }

        $products = $query->latest()->paginate(10);

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.create', [
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('company_name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'unit_id' => 'required|exists:units,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'sku' => 'required|max:50|unique:products',
            'barcode' => 'nullable|max:100',
            'serial_number' => 'nullable|max:100',
            'product_name' => 'required|max:255',
            'description' => 'nullable',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'status' => 'required|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $openingStock = (float) $validated['stock'];
        $buyPrice = round((float) $validated['buy_price'], 2);
        $validated['average_cost'] = $openingStock > 0 ? $buyPrice : 0;

        DB::transaction(function () use ($validated, $openingStock, $buyPrice): void {
            $product = Product::create($validated);

            if ($openingStock > 0 && Auth::id() !== null) {
                StockMovement::create([
                    'product_id' => $product->id,
                    'movement_type' => 'Opening Stock',
                    'reference_no' => $product->sku,
                    'reference_id' => $product->id,
                    'qty_in' => $openingStock,
                    'qty_out' => 0,
                    'balance' => $openingStock,
                    'unit_cost' => $buyPrice,
                    'remark' => 'Opening Stock',
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Product created successfully.');
    }

    public function show(Product $product): View
    {
        $product->load([
            'category',
            'brand',
            'unit',
            'supplier',
        ]);

        return view('products.show', compact('product'));
    }

    public function barcode(Product $product): View
    {
        return view('products.barcode', compact('product'));
    }

    public function edit(Product $product): View
    {
        return view('products.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'brands' => Brand::orderBy('name')->get(),
            'units' => Unit::orderBy('name')->get(),
            'suppliers' => Supplier::orderBy('company_name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'category_id' => 'required|exists:categories,id',
            'brand_id' => 'required|exists:brands,id',
            'unit_id' => 'required|exists:units,id',
            'supplier_id' => 'required|exists:suppliers,id',
            'sku' => 'required|max:50|unique:products,sku,'.$product->id,
            'barcode' => 'nullable|max:100',
            'serial_number' => 'nullable|max:100',
            'product_name' => 'required|max:255',
            'description' => 'nullable',
            'buy_price' => 'required|numeric|min:0',
            'sell_price' => 'required|numeric|min:0',
            'minimum_stock' => 'required|integer|min:0',
            'stock' => 'required|integer|min:0',
            'status' => 'required|boolean',
            'image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('image')) {

            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $oldStock = (float) $product->stock;
        $newStock = (float) $validated['stock'];
        $buyPrice = round((float) $validated['buy_price'], 2);

        if ((float) $product->average_cost <= 0 && $newStock > 0 && $buyPrice > 0) {
            $validated['average_cost'] = $buyPrice;
        }

        DB::transaction(function () use ($product, $validated, $oldStock, $newStock, $buyPrice): void {
            $hasMovements = $product->stockMovements()->exists();

            $product->update($validated);

            $delta = round($newStock - $oldStock, 2);

            if ($delta !== 0.0 && Auth::id() !== null) {
                $unitCost = (float) ($product->average_cost > 0 ? $product->average_cost : $buyPrice);

                StockMovement::create([
                    'product_id' => $product->id,
                    'movement_type' => (! $hasMovements && $delta > 0) ? 'Opening Stock' : 'Adjustment',
                    'reference_no' => $product->sku,
                    'reference_id' => $product->id,
                    'qty_in' => $delta > 0 ? $delta : 0,
                    'qty_out' => $delta < 0 ? abs($delta) : 0,
                    'balance' => $newStock,
                    'unit_cost' => $unitCost,
                    'remark' => (! $hasMovements && $delta > 0) ? 'Opening Stock' : 'Product Stock Adjustment',
                    'created_by' => Auth::id(),
                ]);
            }
        });

        return redirect()
            ->route('products.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        $product->delete();

        return redirect()
            ->route('products.index')
            ->with('success', 'Product deleted successfully.');
    }
}
