<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Enums\ScreenshotSlot;
use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\UpdateScreenshotRequest;
use App\Http\Requests\SuperAdmin\UpdateScreenshotSectionRequest;
use App\Services\Marketing\ScreenshotService;
use App\Services\SuperAdminUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ScreenshotsController extends Controller
{
    public function __construct(
        private ScreenshotService $screenshots,
        private SuperAdminUrl $superAdminUrl,
    ) {}

    public function editSection(): View
    {
        return view('super-admin.marketing.screenshots.editSection', [
            'enabled' => $this->screenshots->sectionEnabled(),
        ]);
    }

    public function updateSection(UpdateScreenshotSectionRequest $request): RedirectResponse
    {
        $this->screenshots->updateSection($request->boolean('enabled'));

        return $this->backToSettings();
    }

    public function edit(string $slot): View
    {
        return view('super-admin.marketing.screenshots.edit', [
            'screenshot' => $this->screenshots->all()->get($slot),
            'positions' => range(1, count(ScreenshotSlot::phones())),
        ]);
    }

    public function update(UpdateScreenshotRequest $request, string $slot): RedirectResponse
    {
        $this->screenshots->update(ScreenshotSlot::from($slot), $request->validated(), $request->file('image'));

        return $this->backToSettings();
    }

    private function backToSettings(): RedirectResponse
    {
        return redirect($this->superAdminUrl->route('superAdmin.marketing.show'))->with('status', 'Settings saved.');
    }
}
