<?php

namespace App\Http\Controllers;

use App\Http\Requests\Services\StoreServiceTaxRateRequest;
use App\Models\Service;
use App\Models\ServiceTaxRate;
use App\Services\ServiceTaxRateService;
use App\Services\TenantContext;
use App\Services\TenantUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ServiceTaxRatesController extends Controller
{
    public function __construct(
        private ServiceTaxRateService $serviceTaxRateService,
        private TenantContext $tenantContext,
        private TenantUrl $tenantUrl,
    ) {}

    public function create(Request $request, string $subdomain, Service $service): View
    {
        abort_unless($request->user()->can('services.edit'), 403);

        return view('admin.services.taxRates.create', [
            'service' => $service,
            'currentRate' => $service->effectiveTaxRate((float) $this->tenantContext->get()->default_gst_rate),
        ]);
    }

    public function store(StoreServiceTaxRateRequest $request, string $subdomain, Service $service): RedirectResponse
    {
        abort_unless($request->user()->can('services.edit'), 403);

        $this->serviceTaxRateService->schedule(
            $service,
            (string) $request->validated('tax_rate'),
            $request->validated('effective_from'),
            $request->user()->id,
        );

        return redirect($this->tenantUrl->route('services.show', ['service' => $service]).'#gst-rates')->with('status', 'GST rate saved.');
    }

    public function destroy(Request $request, string $subdomain, Service $service, ServiceTaxRate $taxRate): RedirectResponse
    {
        abort_unless($request->user()->can('services.edit'), 403);
        abort_unless($taxRate->service_id === $service->id, 404);

        $this->serviceTaxRateService->remove($taxRate);

        return redirect($this->tenantUrl->route('services.show', ['service' => $service]).'#gst-rates')->with('status', 'GST rate removed.');
    }
}
