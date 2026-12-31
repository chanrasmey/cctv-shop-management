<?php

namespace App\Exports;

use App\Models\Brand;
use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use Illuminate\Support\Enumerable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class StockReportExport
{
    /**
     * @param  Enumerable<int, Product>  $products
     * @param  array<string, mixed>  $filters
     */
    public function export(Enumerable $products, array $filters = []): Xlsx
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $company = CompanySetting::first();

        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', $company->company_name ?? config('app.name'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 16],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', 'Stock Report');
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 13],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);

        $categoryName = ! empty($filters['category_id'])
            ? (Category::find((int) $filters['category_id'])->name ?? 'All')
            : 'All';
        $brandName = ! empty($filters['brand_id'])
            ? (Brand::find((int) $filters['brand_id'])->name ?? 'All')
            : 'All';

        $sheet->setCellValue('A4', 'Category: '.$categoryName);
        $sheet->setCellValue('C4', 'Brand: '.$brandName);
        $sheet->setCellValue('E4', 'Search: '.($filters['search'] ?? '-'));

        $headers = [
            'SKU',
            'Product',
            'Category',
            'Brand',
            'Unit',
            'Stock',
            'Average Cost',
            'Selling Price',
            'Stock Value',
        ];

        $row = 6;
        foreach ($headers as $index => $header) {
            $column = chr(65 + $index);
            $sheet->setCellValue($column.$row, $header);
        }

        $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'D9EAD3'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN],
            ],
        ]);

        $row++;
        $startDataRow = $row;

        foreach ($products as $product) {
            $stockValue = (float) $product->stock * (float) $product->average_cost;

            $sheet->fromArray([
                $product->sku,
                $product->product_name,
                $product->category->name ?? '-',
                $product->brand->name ?? '-',
                $product->unit->name ?? '-',
                (float) $product->stock,
                (float) $product->average_cost,
                (float) $product->sell_price,
                $stockValue,
            ], null, "A{$row}");

            $sheet->getStyle("A{$row}:I{$row}")
                ->getBorders()
                ->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN);

            $row++;
        }

        $endDataRow = $row - 1;

        $sheet->setCellValue("E{$row}", 'TOTAL');
        if ($endDataRow >= $startDataRow) {
            $sheet->setCellValue("F{$row}", "=SUM(F{$startDataRow}:F{$endDataRow})");
            $sheet->setCellValue("I{$row}", "=SUM(I{$startDataRow}:I{$endDataRow})");
        } else {
            $sheet->setCellValue("F{$row}", 0);
            $sheet->setCellValue("I{$row}", 0);
        }

        $sheet->getStyle("E{$row}:I{$row}")->getFont()->setBold(true);
        $sheet->getStyle("G{$startDataRow}:I{$row}")
            ->getNumberFormat()
            ->setFormatCode('#,##0.00');

        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        return new Xlsx($spreadsheet);
    }
}
