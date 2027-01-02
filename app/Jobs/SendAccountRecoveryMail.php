<?php

namespace App\Jobs;

use App\Services\AccountRecoveryService;
use Illuminate\Contracts\Queue\ShouldBeEncrypted;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Throwable;

class SendAccountRecoveryMail implements ShouldBeEncrypted, ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $email,
        public ?string $ip,
        public string $rootUrl,
    ) {}

    public function handle(AccountRecoveryService $recovery): void
    {
        // Links must carry the scheme and port of the site the person used.
        URL::useOrigin($this->rootUrl);

        try {
            $recovery->sendMail($this->email, $this->ip);
        } catch (Throwable $exception) {
            // Reported without the trace, which could hold a link.
            Log::error('Account recovery mail failed: '.$exception->getMessage());
        } finally {
            URL::useOrigin(null);
        }
    }
}
