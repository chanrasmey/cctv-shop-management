<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStockAdjustmentRequest;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Services\Inventory\StockAdjustmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class StockAdjustmentController extends Controller
{
    public function __construct(
        protected StockAdjustmentService $adjustmentService
    ) {}

    public function index(Request $request): View
    {
        $query = StockAdjustment::query()
            ->with(['product.unit', 'creator'])
            ->latestFirst();

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('adjustment_no', 'like', "%{$search}%")
                    ->orWhere('reason', 'like', "%{$search}%")
                    ->orWhereHas('product', function ($pq) use ($search): void {
                        $pq->where('product_name', 'like', "%{$search}%")
                            ->orWhere('sku', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('adjustment_type')) {
            $query->where('adjustment_type', $request->input('adjustment_type'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('adjustment_date', '>=', (string) $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('adjustment_date', '<=', (string) $request->input('date_to'));
        }

        $adjustments = $query->paginate(15)->withQueryString();

        return view('stock_adjustments.index', [
            'adjustments' => $adjustments,
            'totalCount' => StockAdjustment::query()->count(),
            'increaseCount' => StockAdjustment::query()->where('adjustment_type', 'Increase')->count(),
            'decreaseCount' => StockAdjustment::query()->where('adjustment_type', 'Decrease')->count(),
        ]);
    }

    public function create(): View
    {
        $products = Product::query()
            ->with('unit')
            ->where('status', true)
            ->orderBy('product_name')
            ->get();

        return view('stock_adjustments.create', [
            'adjustmentNo' => $this->adjustmentService->generateAdjustmentNumber(),
            'products' => $products,
        ]);
    }

    public function store(StoreStockAdjustmentRequest $request): RedirectResponse
    {
        try {
            $adjustment = $this->adjustmentService->create($request->validated());

            return redirect()
                ->route('stock-adjustments.show', $adjustment)
                ->with('success', "Stock adjustment {$adjustment->adjustment_no} recorded successfully.");
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function show(StockAdjustment $stockAdjustment): View
    {
        $stockAdjustment->load(['product.unit', 'creator']);

        return view('stock_adjustments.show', [
            'adjustment' => $stockAdjustment,
        ]);
    }
}
