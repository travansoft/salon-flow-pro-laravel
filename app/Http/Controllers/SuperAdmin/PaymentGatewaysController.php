<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdatePaymentGatewayRequest;
use App\Services\Payments\PaymentGatewayManager;
use App\Services\SuperAdmin\PaymentGatewaySettingsService;
use App\Services\SuperAdminUrl;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentGatewaysController extends Controller
{
    public function __construct(
        private PaymentGatewaySettingsService $settings,
        private PaymentGatewayManager $drivers,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function index(): View
    {
        return view('super-admin.payment-gateways.index', ['gateways' => $this->settings->overview()]);
    }

    public function edit(string $gateway): View
    {
        $this->ensureKnown($gateway);

        return view('super-admin.payment-gateways.edit', $this->settings->find($gateway));
    }

    public function update(UpdatePaymentGatewayRequest $request, string $gateway): RedirectResponse
    {
        $this->settings->save($gateway, $request->validated('mode'), $request->safe()->except('mode'));

        return redirect($this->superAdminUrl->route('superAdmin.paymentGateways.index'))->with('status', 'Gateway settings saved.');
    }

    public function toggle(Request $request, string $gateway): RedirectResponse
    {
        $this->ensureKnown($gateway);

        $enable = $request->boolean('enabled');

        try {
            $this->settings->setEnabled($gateway, $enable);
        } catch (DomainException $exception) {
            return redirect($this->superAdminUrl->route('superAdmin.paymentGateways.index'))->withErrors(['payment_gateway' => $exception->getMessage()]);
        }

        return redirect($this->superAdminUrl->route('superAdmin.paymentGateways.index'))
            ->with('status', $enable ? 'Gateway turned on.' : 'Gateway turned off.');
    }

    private function ensureKnown(string $gateway): void
    {
        abort_unless($this->drivers->supports($gateway), 404);
    }
}
