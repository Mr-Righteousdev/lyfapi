<?php

namespace App\Actions;

use App\Models\Tenant;
use App\Models\UtilityBill;

class RentStatus extends Action
{
    public function rules(): array
    {
        return ['period' => ['nullable', 'date_format:Y-m']];
    }

    public function descriptions(): array
    {
        return ['period' => 'YYYY-MM; defaults to this month'];
    }

    public function handle(array $input): mixed
    {
        $period = $input['period'] ?? now()->format('Y-m');
        $tenants = Tenant::with('unit')->where('active', true)->orderBy('name')->get()
            ->map(fn (Tenant $tenant) => $tenant->rentStatus($period));

        return [
            'period' => $period,
            'tenants' => $tenants,
            'expected' => $tenants->sum('rent'),
            'collected' => $tenants->sum('paid'),
            'unchecked_utilities' => UtilityBill::where('status', 'unchecked')->count(),
        ];
    }

    public function toolDescription(): string
    {
        return 'Who has paid rent this month (paid, partial or owing), with arrears, plus how many utility bills still need checking.';
    }
}
