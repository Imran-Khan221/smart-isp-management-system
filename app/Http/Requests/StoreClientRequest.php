<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClientRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('clients.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['nullable', 'string', 'max:40', 'unique:clients,customer_id'],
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
            'pppoe_username' => ['nullable', 'string', 'max:80', 'unique:clients,pppoe_username'],
            'pppoe_password' => ['nullable', 'string', 'max:100'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'string', 'max:30'],
            'installation_date' => ['nullable', 'date'],
            'subscription_start_date' => ['nullable', 'date'],
            'monthly_fee' => ['nullable', 'numeric', 'min:0'],
            'is_waiver' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended', 'pending', 'left'])],
            'create_portal_account' => ['nullable', 'boolean'],
            'portal_username' => ['nullable', 'string', 'max:80', 'unique:users,username'],
            'portal_password' => ['nullable', 'string', 'min:6'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
