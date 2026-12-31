<?php

namespace App\Services\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfReportService
{
    /**
     * Download PDF.
     *
     * @param  array<string, mixed>  $data
     */
    public function download(
        string $view,
        array $data,
        string $filename,
        string $paper = 'a4',
        string $orientation = 'landscape'
    ): Response {
        return Pdf::loadView($view, $data)
            ->setPaper($paper, $orientation)
            ->download($filename);
    }

    /**
     * Stream PDF in browser.
     *
     * @param  array<string, mixed>  $data
     */
    public function stream(
        string $view,
        array $data,
        string $paper = 'a4',
        string $orientation = 'landscape'
    ): Response {
        return Pdf::loadView($view, $data)
            ->setPaper($paper, $orientation)
            ->stream();
    }
}
