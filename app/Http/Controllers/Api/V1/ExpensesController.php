<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Expenses\ExpenseFilterRequest;
use App\Http\Requests\Expenses\StoreExpenseRequest;
use App\Http\Requests\Expenses\UpdateExpenseRequest;
use App\Http\Resources\Api\V1\ExpenseResource;
use App\Models\Expense;
use App\Repositories\Contracts\ExpenseRepositoryInterface;
use App\Services\ExpenseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpensesController extends Controller
{
    private const DefaultPerPage = 30;

    public function __construct(
        private ExpenseRepositoryInterface $expenseRepository,
        private ExpenseService $expenseService,
    ) {}

    public function index(ExpenseFilterRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('expenses.view'), 403);

        [$from, $to] = $request->range();

        $expenses = $this->expenseRepository->getFiltered($from, $to, $request->filters());

        $perPage = min(max((int) $request->query('per_page', self::DefaultPerPage), 1), 100);
        $page = max((int) $request->query('page', 1), 1);

        return response()->json([
            'data' => ExpenseResource::collection($expenses->forPage($page, $perPage)->values()),
            'meta' => [
                'current_page' => $page,
                'last_page' => max((int) ceil($expenses->count() / $perPage), 1),
                'total' => $expenses->count(),
                'total_amount' => (float) $this->expenseService->totalOf($expenses),
                'from' => $from->format('Y-m-d'),
                'to' => $to->format('Y-m-d'),
            ],
        ]);
    }

    public function show(Request $request, string $subdomain, int $expenseId): JsonResponse
    {
        abort_unless($request->user()->can('expenses.view'), 403);

        $expense = $this->findOrFail($expenseId);

        return response()->json(['data' => new ExpenseResource($expense->load('category'))]);
    }

    public function store(StoreExpenseRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('expenses.create'), 403);

        $expense = $this->expenseService->create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
        ]);

        return response()->json(['data' => new ExpenseResource($expense->load('category'))], 201);
    }

    public function update(UpdateExpenseRequest $request, string $subdomain, int $expenseId): JsonResponse
    {
        abort_unless($request->user()->can('expenses.edit'), 403);

        $expense = $this->findOrFail($expenseId);

        $expense = $this->expenseService->update($expense, $request->validated());

        return response()->json(['data' => new ExpenseResource($expense->load('category'))]);
    }

    public function destroy(Request $request, string $subdomain, int $expenseId): JsonResponse
    {
        abort_unless($request->user()->can('expenses.delete'), 403);

        $expense = $this->findOrFail($expenseId);

        $this->expenseService->delete($expense);

        return response()->json(['message' => 'Expense removed.']);
    }

    private function findOrFail(int $expenseId): Expense
    {
        $expense = $this->expenseRepository->findById($expenseId);

        abort_unless($expense !== null, 404);

        return $expense;
    }
}
