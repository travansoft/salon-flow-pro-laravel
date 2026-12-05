<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateSubscriptionSettingsRequest;
use App\Repositories\Contracts\PlanRepositoryInterface;
use App\Services\SuperAdmin\SubscriptionSettingsService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SubscriptionSettingsController extends Controller
{
    public function __construct(
        private SubscriptionSettingsService $settingsService,
        private PlanRepositoryInterface $planRepository,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function edit(): View
    {
        return view('super-admin.subscription-settings.edit', [
            'settings' => $this->settingsService->current(),
            'plans' => $this->planRepository->getActive(),
        ]);
    }

    public function update(UpdateSubscriptionSettingsRequest $request): RedirectResponse
    {
        $this->settingsService->save($request->settingValues());

        return redirect($this->superAdminUrl->route('superAdmin.subscriptionSettings.edit'))->with('status', 'Settings saved.');
    }
}
