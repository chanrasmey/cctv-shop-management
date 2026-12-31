<?php

namespace App\Http\Controllers;

use App\Exports\PurchaseReturnReportExport;
use App\Services\Reports\PdfReportService;
use App\Services\Reports\PurchaseReturnReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PurchaseReturnReportController extends Controller
{
    protected PurchaseReturnReportService $service;

    protected PdfReportService $pdfService;

    public function __construct(
        PurchaseReturnReportService $service,
        PdfReportService $pdfService
    ) {
        $this->service = $service;
        $this->pdfService = $pdfService;
    }

    public function index(Request $request): View
    {
        $filters = $request->only([
            'date_from',
            'date_to',
            'supplier_id',
            'status',
        ]);

        return view('reports.purchase_returns.index', [
            'returns' => $this->service->returns($filters),
            'summary' => $this->service->summary($filters),
            'suppliers' => $this->service->suppliers(),
            'statuses' => $this->service->statuses(),
            'filters' => $filters,
        ]);
    }

    public function print(Request $request): View
    {
        $filters = $request->only([
            'date_from',
            'date_to',
            'supplier_id',
            'status',
        ]);

        return view('reports.purchase_returns.print', [
            'returns' => $this->service->returnsForPrint($filters),
            'summary' => $this->service->summary($filters),
            'suppliers' => $this->service->suppliers(),
            'statuses' => $this->service->statuses(),
            'filters' => $filters,
            'company' => $this->service->company(),
        ]);
    }

    public function excel(Request $request): StreamedResponse
    {
        $filters = $request->only([
            'date_from',
            'date_to',
            'supplier_id',
            'status',
        ]);

        return (new PurchaseReturnReportExport($filters))
            ->download('Purchase_Return_Report_'.now()->format('Ymd_His').'.xlsx');
    }

    public function pdf(Request $request): Response
    {
        $filters = $request->only([
            'date_from',
            'date_to',
            'supplier_id',
            'status',
        ]);

        return $this->pdfService->download(
            'reports.purchase_returns.pdf',
            [
                'returns' => $this->service->returnsForPrint($filters),
                'summary' => $this->service->summary($filters),
                'suppliers' => $this->service->suppliers(),
                'statuses' => $this->service->statuses(),
                'filters' => $filters,
                'company' => $this->service->company(),
                'generated' => now(),
            ],
            'Purchase_Return_Report_'.now()->format('Ymd_His').'.pdf'
        );
    }
}
