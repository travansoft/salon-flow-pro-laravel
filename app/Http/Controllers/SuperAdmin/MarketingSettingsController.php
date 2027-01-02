<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateMarketingSettingsRequest;
use App\Jobs\RunMarketingSync;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Marketing\MarketingFields;
use App\Services\Marketing\MarketingSettings;
use App\Services\Marketing\MarketingSyncService;
use App\Services\Marketing\ScreenshotService;
use App\Services\SuperAdmin\MarketingSettingsService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MarketingSettingsController extends Controller
{
    public function __construct(
        private MarketingSettings $settings,
        private MarketingSettingsService $settingsService,
        private MarketingSyncService $syncService,
        private TenantRepositoryInterface $tenants,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function show(ScreenshotService $screenshots): View
    {
        return view('super-admin.marketing.show', [
            'groups' => MarketingFields::groups(),
            'settings' => $this->settings,
            'salons' => $this->tenants->getFiltered(null, null),
            'lastRun' => $this->syncService->lastRun(),
            'screenshots' => $screenshots->all(),
            'screenshotsEnabled' => $screenshots->sectionEnabled(),
        ]);
    }

    public function edit(string $group): View
    {
        return view('super-admin.marketing.edit', [
            'group' => $group,
            'definition' => MarketingFields::groups()[$group],
            'settings' => $this->settings,
            'salons' => $this->tenants->getFiltered(null, null),
        ]);
    }

    public function update(UpdateMarketingSettingsRequest $request, string $group): RedirectResponse
    {
        $this->settingsService->save($group, $request->boolean('enabled'), $request->validated());

        return $this->backToSettings('Settings saved.');
    }

    public function destroy(string $group, string $field): RedirectResponse
    {
        $type = MarketingFields::groups()[$group]['fields'][$field]['type'] ?? null;

        abort_unless(in_array($type, [MarketingFields::Secret, MarketingFields::KeyFile], true), 404);

        $this->settingsService->removeSecret($group, $field);

        return $this->backToSettings('Removed.');
    }

    public function test(string $target): RedirectResponse
    {
        $result = $this->syncService->test($target);

        return $this->backToSettings(($result['ok'] ? 'Connection test passed. ' : 'Connection test failed. ').$result['message']);
    }

    public function sync(): RedirectResponse
    {
        RunMarketingSync::dispatch();

        return $this->backToSettings('Sync started. Refresh this page in a minute to see the result.');
    }

    private function backToSettings(string $status): RedirectResponse
    {
        return redirect($this->superAdminUrl->route('superAdmin.marketing.show'))->with('status', $status);
    }
}
