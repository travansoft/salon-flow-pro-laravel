<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\TenantSettings\UpdateTenantSettingsRequest;
use App\Models\Tenant;
use App\Services\TenantContext;
use App\Services\TenantSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function __construct(
        private TenantSettingsService $settingsService,
        private TenantContext $tenantContext,
    ) {}

    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('settings.view'), 403);

        return response()->json(['data' => $this->payload($this->tenantContext->get())]);
    }

    public function update(UpdateTenantSettingsRequest $request): JsonResponse
    {
        abort_unless($request->user()->can('settings.edit'), 403);

        $tenant = $this->settingsService->update(
            $this->tenantContext->get(),
            $request->safe()->except(['print_logo', 'ui_logo', 'remove_print_logo', 'remove_ui_logo']),
            [
                'print_logo' => $request->file('print_logo'),
                'ui_logo' => $request->file('ui_logo'),
                'remove_print_logo' => $request->boolean('remove_print_logo'),
                'remove_ui_logo' => $request->boolean('remove_ui_logo'),
            ],
        );

        return response()->json(['data' => $this->payload($tenant)]);
    }

    /** @return array<string, mixed> */
    private function payload(Tenant $tenant): array
    {
        return [
            'name' => $tenant->name,
            'legal_name' => $tenant->legal_name,
            'address' => $tenant->address,
            'phone' => $tenant->phone,
            'gst_number' => $tenant->gst_number,
            'gst_state_code' => $tenant->gst_state_code,
            'default_gst_rate' => (float) $tenant->default_gst_rate,
            'gst_inclusive' => (bool) $tenant->gst_inclusive,
            'check_staff_availability' => (bool) $tenant->check_staff_availability,
            'has_print_logo' => $tenant->print_logo !== null,
            'has_ui_logo' => $tenant->ui_logo !== null,
        ];
    }
}
