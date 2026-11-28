<?php

namespace App\Http\Middleware;

use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Services\BranchContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stateless counterpart of ResolveBranch: the client names its branch in the
 * X-Branch-Id header, which is always re-validated against the user's actual
 * branch assignments. A single-branch user needs no header.
 */
class ResolveApiBranch
{
    public function __construct(
        private BranchContext $branchContext,
        private BranchRepositoryInterface $branches,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $assignedBranchIds = $request->user()->branches()->pluck('branches.id');

        if ($assignedBranchIds->isEmpty()) {
            $this->branchContext->markNoneResolved();

            return $next($request);
        }

        $requestedId = $request->header('X-Branch-Id');

        $resolvedId = $assignedBranchIds->count() === 1
            ? $assignedBranchIds->first()
            : $assignedBranchIds->first(fn ($id): bool => (string) $id === (string) $requestedId);

        if ($resolvedId === null) {
            $this->branchContext->markNoneResolved();

            return $next($request);
        }

        $branch = $this->branches->findById($resolvedId);

        if (! $branch) {
            $this->branchContext->markNoneResolved();

            return $next($request);
        }

        $this->branchContext->set($branch);

        return $next($request);
    }
}
