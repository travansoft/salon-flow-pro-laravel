<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Inventory\UpdateInventoryCategoryRequest;

class UpdateInventoryCategoryApiRequest extends UpdateInventoryCategoryRequest
{
    protected function prepareForValidation(): void
    {
        // API routes carry the raw id (route-model binding runs before the branch is resolved); the web rules read the {category} parameter for their unique-ignore.
        $this->route()->setParameter('category', $this->route('categoryId'));
    }
}
