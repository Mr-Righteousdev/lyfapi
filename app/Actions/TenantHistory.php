<?php

namespace App\Actions;

use App\Models\Tenant;
use Illuminate\Validation\Rule;

class TenantHistory extends Action
{
    public function rules(): array
    {
        return ['tenant_id' => ['required', 'string', Rule::exists('tenants', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        $tenant = Tenant::with('unit')->whereKey($input['tenant_id'])->firstOrFail();

        return [
            'tenant' => $tenant,
            'status' => $tenant->rentStatus(now()->format('Y-m')),
            'payments' => $tenant->payments()->orderByDesc('paid_on')->get(),
        ];
    }

    public function toolDescription(): string
    {
        return "A tenant's rent payments and current arrears.";
    }
}
