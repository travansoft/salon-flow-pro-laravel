<?php

namespace App\Services;

use App\Models\Tenant;
use App\Repositories\Contracts\TenantRepositoryInterface;
use Illuminate\Http\UploadedFile;

class TenantSettingsService
{
    public function __construct(private TenantRepositoryInterface $tenantRepository) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array{print_logo?: ?UploadedFile, ui_logo?: ?UploadedFile, remove_print_logo?: bool, remove_ui_logo?: bool}  $logos
     */
    public function update(Tenant $tenant, array $data, array $logos = []): Tenant
    {
        $data['print_logo'] = $this->resolveLogo($tenant->print_logo, $logos['print_logo'] ?? null, $logos['remove_print_logo'] ?? false);
        $data['ui_logo'] = $this->resolveLogo($tenant->ui_logo, $logos['ui_logo'] ?? null, $logos['remove_ui_logo'] ?? false);

        return $this->tenantRepository->update($tenant, $data);
    }

    private function resolveLogo(?string $current, ?UploadedFile $file, bool $remove): ?string
    {
        if ($remove) {
            return null;
        }

        if (! $file) {
            return $current;
        }

        $base64 = base64_encode(file_get_contents($file->getRealPath()));

        return "data:{$file->getMimeType()};base64,{$base64}";
    }
}
