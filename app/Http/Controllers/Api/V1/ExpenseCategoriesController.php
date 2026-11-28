<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expenses\StoreExpenseCategoryRequest;
use App\Http\Requests\Expenses\UpdateExpenseCategoryRequest;
use App\Http\Resources\Api\V1\ExpenseCategoryResource;
use App\Models\ExpenseCategory;
use App\Repositories\Contracts\ExpenseCategoryRepositoryInterface;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseCategoriesController extends Controller
{
    public function __construct(
        private ExpenseCategoryRepositoryInterface $categoryRepository,
        private ExpenseService $expenseService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('expenses.view'), 403);

        return response()->json([
            'data' => ExpenseCategoryResource::collection($this->categoryRepository->getAll()),
        ]);
    }

    public function store(StoreExpenseCategoryRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('expenses.create'), 403);

        $category = $this->expenseService->createCategory($request->validated());

        return response()->json(['data' => new ExpenseCategoryResource($category)], 201);
    }

    public function update(UpdateExpenseCategoryRequest $request, string $subdomain, ExpenseCategory $category): JsonResponse
    {
        abort_unless($request->user()->can('expenses.edit'), 403);

        $category = $this->expenseService->updateCategory($category, $request->validated());

        return response()->json(['data' => new ExpenseCategoryResource($category)]);
    }

    public function destroy(Request $request, string $subdomain, ExpenseCategory $category): JsonResponse
    {
        abort_unless($request->user()->can('expenses.delete'), 403);

        $this->expenseService->deleteCategory($category);

        return response()->json(['message' => 'Category removed.']);
    }
}
