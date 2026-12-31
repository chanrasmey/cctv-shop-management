<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceTicketRequest extends FormRequest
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
                'in:Open,In Progress,Resolved',
            ],

            'resolution_notes' => [
                'nullable',
                'string',
            ],

            'remark' => [
                'nullable',
                'string',
            ],

        ];
    }
}
