<?php

namespace App\Http\Controllers;

use App\Exports\StockReportExport;
use App\Services\Reports\PdfReportService;
use App\Services\Reports\StockReportService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockReportController extends Controller
{
    public function __construct(
        protected StockReportService $service,
        protected PdfReportService $pdfService
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->only([
            'category_id',
            'brand_id',
            'search',
        ]);

        return view('reports.stock.index', [
            'products' => $this->service->products($filters),
            'summary' => $this->service->summary($filters),
            'categories' => $this->service->categories(),
            'brands' => $this->service->brands(),
            'filters' => $filters,
        ]);
    }

    public function print(Request $request): View
    {
        $filters = $request->only([
            'category_id',
            'brand_id',
            'search',
        ]);

        return view('reports.stock.print', [
            'products' => $this->service->productsForPrint($filters),
            'summary' => $this->service->summary($filters),
            'company' => $this->service->company(),
            'filters' => $filters,
        ]);
    }

    public function excel(Request $request): StreamedResponse
    {
        $filters = $request->only([
            'category_id',
            'brand_id',
            'search',
        ]);

        $writer = (new StockReportExport)->export(
            $this->service->productsForPrint($filters),
            $filters
        );

        return response()->streamDownload(
            function () use ($writer): void {
                $writer->save('php://output');
            },
            'Stock_Report_'.now()->format('Ymd_His').'.xlsx',
            [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }

    public function pdf(Request $request): Response
    {
        $filters = $request->only([
            'category_id',
            'brand_id',
            'search',
        ]);

        return $this->pdfService->download(
            'reports.stock.pdf',
            [
                'products' => $this->service->productsForPrint($filters),
                'summary' => $this->service->summary($filters),
                'company' => $this->service->company(),
                'filters' => $filters,
                'generated' => now(),
            ],
            'Stock_Report_'.now()->format('Ymd_His').'.pdf'
        );
    }
}
