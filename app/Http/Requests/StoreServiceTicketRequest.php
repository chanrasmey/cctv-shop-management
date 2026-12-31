<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreServiceTicketRequest extends FormRequest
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

            'customer_id' => [
                'required',
                'exists:customers,id',
            ],

            'installation_job_id' => [
                'nullable',
                'exists:installation_jobs,id',
            ],

            'technician_id' => [
                'nullable',
                'exists:technicians,id',
            ],

            'subject' => [
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'priority' => [
                'nullable',
                'in:Low,Medium,High,Urgent',
            ],

            'status' => [
                'nullable',
                'in:Open,In Progress',
            ],

            'reported_date' => [
                'nullable',
                'date',
            ],

            'remark' => [
                'nullable',
                'string',
            ],

        ];
    }
}
