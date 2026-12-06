<?php

namespace App\Http\Controllers;

use App\Services\SalonSubscriptionService;
use App\Services\TenantContext;
use Illuminate\View\View;

class SubscriptionPaymentsController extends Controller
{
    public function __construct(
        private SalonSubscriptionService $subscriptions,
        private TenantContext $tenantContext,
    ) {}

    public function index(): View
    {
        abort_unless(auth()->user()->can('subscription.view'), 403);

        return view('admin.subscription.payments', [
            'payments' => $this->subscriptions->paymentHistory($this->tenantContext->get()),
        ]);
    }
}
