<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Inventory\UpdateProductRequest;

class UpdateInventoryProductRequest extends UpdateProductRequest
{
    protected function prepareForValidation(): void
    {
        // API routes carry the raw id (route-model binding runs before the branch is resolved); the web rules read the {product} parameter for their unique-ignore.
        $this->route()->setParameter('product', $this->route('productId'));
    }
}
