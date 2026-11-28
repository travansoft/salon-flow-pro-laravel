<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Billing\CorrectBillGstRateRequest;
use App\Services\BillGstRateCorrectionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class BillGstCorrectionsController extends Controller
{
    public function __construct(private BillGstRateCorrectionService $correctionService) {}

    public function store(CorrectBillGstRateRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('billing.correctGst'), 403);

        $data = $request->validated();
        $apply = $request->boolean('confirm');

        $result = $this->correctionService->correct(
            (string) $data['from_rate'],
            (string) $data['to_rate'],
            Carbon::parse($data['from_date']),
            Carbon::parse($data['to_date']),
            $apply,
            $request->user()->id,
        );

        return response()->json(['data' => ['applied' => $apply, ...$result]]);
    }
}
