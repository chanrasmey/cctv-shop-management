<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMaintenanceScheduleRequest extends FormRequest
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
            'customer_id' => ['required', 'exists:customers,id'],
            'installation_job_id' => ['nullable', 'exists:installation_jobs,id'],
            'technician_id' => ['nullable', 'exists:technicians,id'],
            'frequency' => ['required', 'in:Monthly,Quarterly,Semi-Annually,Annually'],
            'start_date' => ['nullable', 'date'],
            'next_due_date' => ['required', 'date'],
            'status' => ['nullable', 'in:Active,Paused'],
            'description' => ['nullable', 'string'],
            'remark' => ['nullable', 'string'],
        ];
    }
}
