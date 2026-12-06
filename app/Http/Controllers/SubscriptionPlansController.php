<?php

namespace App\Http\Controllers;

use App\Services\Payments\GatewayPaymentService;
use App\Services\SalonSubscriptionService;
use App\Services\TenantContext;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SubscriptionPlansController extends Controller
{
    public function __construct(
        private SalonSubscriptionService $subscriptions,
        private GatewayPaymentService $payments,
        private TenantContext $tenantContext,
    ) {}

    public function index(Request $request): View
    {
        abort_unless(auth()->user()->can('subscription.view'), 403);

        return view('admin.subscription.plans', [
            ...$this->subscriptions->pageData(
                $this->tenantContext->get(),
                $request->string('plan')->value() ?: null,
                $request->string('period')->value() ?: null,
            ),
            'gateways' => $this->payments->availableGateways(),
        ]);
    }
}
