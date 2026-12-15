<?php

namespace App\Actions;

class AddIncome extends RecordTransaction
{
    protected function type(): string
    {
        return 'income';
    }

    public function toolDescription(): string
    {
        return 'Record money received into an account, e.g. salary or a gift. Raises the account balance.';
    }
}
