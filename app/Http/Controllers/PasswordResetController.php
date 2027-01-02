<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRecovery\SetNewPasswordRequest;
use App\Http\Requests\AccountRecovery\VerifyResetLinkRequest;
use App\Services\AccountRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    private const SessionKey = 'password_reset';

    public function __construct(private AccountRecoveryService $recovery) {}

    public function open(): View
    {
        return view('auth.recovery.open');
    }

    public function verify(VerifyResetLinkRequest $request): RedirectResponse
    {
        $token = $this->recovery->findByLink($request->validated('token'));

        if ($token === null) {
            return redirect()->route('passwordReset.invalid');
        }

        $request->session()->put(self::SessionKey, [
            'salon_id' => strstr($request->validated('token'), '.', true),
            'token_id' => $token->id,
        ]);

        return redirect()->route('passwordReset.edit');
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $reset = $request->session()->get(self::SessionKey);

        if (! $reset || ! $this->recovery->isStillUsable($reset['salon_id'], $reset['token_id'])) {
            return redirect()->route('passwordReset.invalid');
        }

        return view('auth.recovery.newPassword');
    }

    public function update(SetNewPasswordRequest $request): RedirectResponse
    {
        $reset = $request->session()->get(self::SessionKey);

        $account = $reset
            ? $this->recovery->resetPassword($reset['salon_id'], $reset['token_id'], $request->validated('password'))
            : null;

        if ($account === null) {
            return redirect()->route('passwordReset.invalid');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login.bySlug', ['slug' => $account['salon_id']])
            ->withInput(['username' => $account['username']])
            ->with('status', 'Your new password is saved. Log in with it.');
    }

    public function invalid(): View
    {
        return view('auth.recovery.invalid');
    }
}
