<?php

namespace App\Http\Controllers;

use App\Http\Requests\TenantSettings\UpdateTenantSettingsRequest;
use App\Services\TenantContext;
use App\Services\TenantSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TenantSettingsController extends Controller
{
    public function __construct(
        private TenantSettingsService $settingsService,
        private TenantContext $tenantContext,
    ) {}

    public function edit(Request $request): View
    {
        abort_unless($request->user()->can('settings.view'), 403);

        return view('admin.settings.edit', ['tenant' => $this->tenantContext->get()]);
    }

    public function update(UpdateTenantSettingsRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('settings.edit'), 403);

        $this->settingsService->update(
            $this->tenantContext->get(),
            $request->safe()->except(['print_logo', 'ui_logo', 'remove_print_logo', 'remove_ui_logo']),
            [
                'print_logo' => $request->file('print_logo'),
                'ui_logo' => $request->file('ui_logo'),
                'remove_print_logo' => $request->boolean('remove_print_logo'),
                'remove_ui_logo' => $request->boolean('remove_ui_logo'),
            ],
        );

        return back()->with('status', 'Settings updated.');
    }
}
