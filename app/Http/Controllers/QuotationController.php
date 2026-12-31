<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreQuotationRequest;
use App\Http\Requests\UpdateQuotationRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;
use App\Models\Service;
use App\Services\Quotations\QuotationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class QuotationController extends Controller
{
    public function __construct(
        protected QuotationService $quotationService
    ) {}

    public function index(Request $request): View
    {
        $query = Quotation::with(['customer', 'creator']);

        if ($request->filled('keyword')) {

            $keyword = $request->keyword;

            $query->where(function ($q) use ($keyword) {

                $q->where('quotation_no', 'like', "%{$keyword}%")
                    ->orWhereHas('customer', function ($c) use ($keyword) {
                        $c->where('name', 'like', "%{$keyword}%");
                    });

            });

        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('customer_id')) {
            $query->where('customer_id', $request->customer_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('quotation_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('quotation_date', '<=', $request->date_to);
        }

        $quotations = $query
            ->latest('quotation_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => (clone $query)->count(),
            'draft' => (clone $query)->where('status', 'Draft')->count(),
            'sent' => (clone $query)->where('status', 'Sent')->count(),
            'accepted' => (clone $query)->where('status', 'Accepted')->count(),
            'value' => (float) (clone $query)->sum('grand_total'),
        ];

        return view('quotations.index', [
            'quotations' => $quotations,
            'customers' => Customer::orderBy('name')->get(),
            'statuses' => ['Draft', 'Sent', 'Accepted', 'Rejected', 'Expired'],
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        return view('quotations.create', [
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::with('unit')->active()->orderBy('product_name')->get(),
            'services' => Service::active()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreQuotationRequest $request): RedirectResponse
    {
        try {

            $quotation = $this->quotationService->store($request->validated());

            return redirect()
                ->route('quotations.show', $quotation)
                ->with('success', 'Quotation created successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        }
    }

    public function show(Quotation $quotation): View
    {
        $quotation->load(['customer', 'creator', 'details.product', 'details.service', 'installationJobs']);

        return view('quotations.show', compact('quotation'));
    }

    public function edit(Quotation $quotation): View|RedirectResponse
    {
        if (! $quotation->isEditable()) {

            return redirect()
                ->route('quotations.show', $quotation)
                ->with('error', 'Only Draft or Sent quotations can be edited.');

        }

        $quotation->load(['details.product', 'details.service']);

        return view('quotations.edit', [
            'quotation' => $quotation,
            'customers' => Customer::orderBy('name')->get(),
            'products' => Product::with('unit')->active()->orderBy('product_name')->get(),
            'services' => Service::active()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateQuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        try {

            $this->quotationService->update($quotation, $request->validated());

            return redirect()
                ->route('quotations.show', $quotation)
                ->with('success', 'Quotation updated successfully.');

        } catch (Throwable $e) {

            report($e);

            return back()
                ->withInput()
                ->with('error', $e->getMessage());

        }
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        try {

            $this->quotationService->delete($quotation);

            return redirect()
                ->route('quotations.index')
                ->with('success', 'Quotation deleted successfully.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function send(Quotation $quotation): RedirectResponse
    {
        try {

            $this->quotationService->send($quotation);

            return back()->with('success', 'Quotation marked as Sent.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function accept(Quotation $quotation): RedirectResponse
    {
        try {

            $this->quotationService->decide($quotation, 'Accepted');

            return back()->with('success', 'Quotation marked as Accepted.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function reject(Quotation $quotation): RedirectResponse
    {
        try {

            $this->quotationService->decide($quotation, 'Rejected');

            return back()->with('success', 'Quotation marked as Rejected.');

        } catch (Throwable $e) {

            return back()->with('error', $e->getMessage());

        }
    }

    public function print(Quotation $quotation): View
    {
        $quotation->load(['customer', 'creator', 'details.product', 'details.service']);

        return view('quotations.print', compact('quotation'));
    }
}
