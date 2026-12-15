<?php

namespace App\Actions;

class AddExpense extends RecordTransaction
{
    protected function type(): string
    {
        return 'expense';
    }

    public function toolDescription(): string
    {
        return 'Record money spent from an account, e.g. lunch UGX 15,000 from cash. Lowers the account balance.';
    }
}
