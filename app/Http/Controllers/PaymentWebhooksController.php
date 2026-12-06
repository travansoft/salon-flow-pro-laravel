<?php

namespace App\Http\Controllers;

use App\Services\Payments\Exceptions\GatewayException;
use App\Services\Payments\GatewayPaymentService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhooksController extends Controller
{
    public function __construct(private GatewayPaymentService $payments) {}

    public function handle(Request $request, string $gateway): JsonResponse
    {
        try {
            $this->payments->handleNotification($gateway, $request->all());
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 400);
        } catch (GatewayException $exception) {
            report($exception);

            return response()->json(['message' => 'Could not confirm the payment status yet.'], 503);
        }

        return response()->json(['message' => 'OK']);
    }
}
