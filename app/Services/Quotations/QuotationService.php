<?php

namespace App\Services\Quotations;

use App\Models\Product;
use App\Models\Quotation;
use App\Models\Service;
use App\Services\Shared\NumberGeneratorService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class QuotationService
{
    public function generateQuotationNumber(): string
    {
        return NumberGeneratorService::generate(
            'QT',
            Quotation::class,
            'quotation_no'
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function store(array $data): Quotation
    {
        return DB::transaction(function () use ($data) {

            $totals = $this->calculateTotals($data);

            $quotation = Quotation::create([
                'quotation_no' => $this->generateQuotationNumber(),
                'customer_id' => $data['customer_id'],
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount_percent' => $totals['discount_percent'],
                'discount_amount' => $totals['discount_amount'],
                'tax_percent' => $totals['tax_percent'],
                'tax_amount' => $totals['tax_amount'],
                'grand_total' => $totals['grand_total'],
                'status' => $data['status'] ?? 'Draft',
                'remark' => $data['remark'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $this->syncDetails($quotation, $data['items']);

            return $quotation->load(['customer', 'details.product', 'details.service']);
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Quotation $quotation, array $data): Quotation
    {
        return DB::transaction(function () use ($quotation, $data) {

            if (! $quotation->isEditable()) {

                throw ValidationException::withMessages([
                    'status' => 'Only Draft or Sent quotations can be edited.',
                ]);

            }

            $totals = $this->calculateTotals($data);

            $quotation->update([
                'customer_id' => $data['customer_id'],
                'quotation_date' => $data['quotation_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount_percent' => $totals['discount_percent'],
                'discount_amount' => $totals['discount_amount'],
                'tax_percent' => $totals['tax_percent'],
                'tax_amount' => $totals['tax_amount'],
                'grand_total' => $totals['grand_total'],
                'status' => $data['status'] ?? $quotation->status,
                'remark' => $data['remark'] ?? null,
            ]);

            $quotation->details()->delete();
            $this->syncDetails($quotation, $data['items']);

            return $quotation->load(['customer', 'details.product', 'details.service']);
        });
    }

    /**
     * Mark a Draft quotation as Sent to the customer.
     */
    public function send(Quotation $quotation): Quotation
    {
        if (! $quotation->isDraft()) {

            throw ValidationException::withMessages([
                'status' => 'Only Draft quotations can be sent.',
            ]);

        }

        $quotation->update(['status' => 'Sent']);

        return $quotation;
    }

    /**
     * Record the customer's decision on a Sent quotation.
     */
    public function decide(Quotation $quotation, string $decision): Quotation
    {
        if (! in_array($decision, ['Accepted', 'Rejected'], true)) {

            throw new InvalidArgumentException(
                "Invalid decision: {$decision}"
            );

        }

        if (! $quotation->isSent()) {

            throw ValidationException::withMessages([
                'status' => 'Only quotations that have been sent can be Accepted or Rejected.',
            ]);

        }

        $quotation->update(['status' => $decision]);

        return $quotation;
    }

    public function delete(Quotation $quotation): void
    {
        DB::transaction(function () use ($quotation) {

            if (! $quotation->isEditable()) {

                throw ValidationException::withMessages([
                    'status' => 'Only Draft or Sent quotations can be deleted.',
                ]);

            }

            $quotation->details()->delete();
            $quotation->delete();

        });
    }

    /**
     * Recreate line items from validated request data.
     *
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncDetails(Quotation $quotation, array $items): void
    {
        foreach ($items as $item) {

            $itemType = $item['item_type'];

            $unitPrice = round((float) ($item['unit_price'] ?? 0), 2);
            $qty = round((float) ($item['qty'] ?? 0), 2);
            $subtotal = round($unitPrice * $qty, 2);

            $productId = null;
            $serviceId = null;
            $description = $item['description'] ?? null;

            if ($itemType === 'product') {

                $product = Product::findOrFail((int) $item['product_id']);
                $productId = $product->id;
                $description = $description ?: $product->product_name;

            } elseif ($itemType === 'service') {

                $service = Service::findOrFail((int) $item['service_id']);
                $serviceId = $service->id;
                $description = $description ?: $service->name;

            } else {

                throw new InvalidArgumentException(
                    "Invalid item_type: {$itemType}"
                );

            }

            $quotation->details()->create([
                'item_type' => $itemType,
                'product_id' => $productId,
                'service_id' => $serviceId,
                'description' => $description,
                'qty' => $qty,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ]);

        }
    }

    /**
     * Server-side authoritative totals - never trust client-submitted
     * subtotal/grand_total values, matching the convention already
     * established in SaleService.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, float>
     */
    protected function calculateTotals(array $data): array
    {
        $subtotal = 0.0;

        foreach ($data['items'] as $item) {

            $qty = round((float) ($item['qty'] ?? 0), 2);
            $unitPrice = round((float) ($item['unit_price'] ?? 0), 2);

            $subtotal += round($qty * $unitPrice, 2);

        }

        $subtotal = round($subtotal, 2);

        $discountPercent = round((float) ($data['discount_percent'] ?? 0), 2);
        $discountAmount = round($subtotal * ($discountPercent / 100), 2);

        $taxable = round($subtotal - $discountAmount, 2);

        $taxPercent = round((float) ($data['tax_percent'] ?? 0), 2);
        $taxAmount = round($taxable * ($taxPercent / 100), 2);

        $grandTotal = round($taxable + $taxAmount, 2);

        return [
            'subtotal' => $subtotal,
            'discount_percent' => $discountPercent,
            'discount_amount' => $discountAmount,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'grand_total' => $grandTotal,
        ];
    }
}
