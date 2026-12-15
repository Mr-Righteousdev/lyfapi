<?php

namespace App\Actions;

use App\Models\Tenant;
use Illuminate\Validation\Rule;

class EndTenancy extends Action
{
    public bool $requiresConfirmation = true;

    public function rules(): array
    {
        return ['id' => ['required', 'string', Rule::exists('tenants', 'id')->withoutTrashed()]];
    }

    public function handle(array $input): mixed
    {
        $tenant = Tenant::whereKey($input['id'])->firstOrFail();
        $tenant->update(['active' => false]);

        return $tenant;
    }

    public function toolDescription(): string
    {
        return 'Mark a tenant as moved out (keeps their payment history).';
    }
}
