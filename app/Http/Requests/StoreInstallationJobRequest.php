<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInstallationJobRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [

            'quotation_id' => [
                'nullable',
                'exists:quotations,id',
            ],

            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'technician_id' => [
                'nullable',
                'exists:technicians,id',
            ],

            'scheduled_date' => [
                'required',
                'date',
            ],

            'scheduled_time' => [
                'nullable',
                'date_format:H:i',
            ],

            'address' => [
                'nullable',
                'string',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'status' => [
                'nullable',
                'in:Scheduled,In Progress',
            ],

            'remark' => [
                'nullable',
                'string',
            ],

        ];
    }
}
