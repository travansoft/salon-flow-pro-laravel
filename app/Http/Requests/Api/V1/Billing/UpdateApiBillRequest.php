<?php

namespace App\Http\Requests\Api\V1\Billing;

use App\Http\Requests\Billing\UpdateBillRequest;
use App\Repositories\Contracts\BillRepositoryInterface;

class UpdateApiBillRequest extends UpdateBillRequest
{
    /**
     * Implicit route-model binding runs before the API branch is resolved, so
     * the bill is looked up here, once the branch context is available.
     */
    protected function prepareForValidation(): void
    {
        $bill = app(BillRepositoryInterface::class)->findById((int) $this->route('billId'));

        abort_if($bill === null, 404);

        $this->route()->setParameter('bill', $bill);

        parent::prepareForValidation();
    }
}
