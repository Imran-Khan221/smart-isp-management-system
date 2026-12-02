<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clients.manage') ?? false;
    }

    public function rules(): array
    {
        $clientId = $this->route('client')?->id ?? $this->route('client');

        return [
            'customer_id' => ['required', 'string', 'max:40', Rule::unique('clients', 'customer_id')->ignore($clientId)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'nid_number' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:100'],
            'zone' => ['nullable', 'string', 'max:100'],
            'pop_id' => ['nullable', 'exists:pops,id'],
            'package_id' => ['nullable', 'exists:packages,id'],
            'server_id' => ['nullable', 'exists:servers,id'],
            'assigned_technician_id' => ['nullable', 'exists:employees,id'],
            'connection_type' => ['required', Rule::in(['PPPoE', 'Static IP', 'Hotspot'])],
            'pppoe_username' => ['nullable', 'string', 'max:80', Rule::unique('clients', 'pppoe_username')->ignore($clientId)],
            'pppoe_password' => ['nullable', 'string', 'max:100'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:30'],
            'installation_date' => ['nullable', 'date'],
            'subscription_start_date' => ['nullable', 'date'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'is_waiver' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended', 'pending', 'left'])],
            'left_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
