<?php

namespace App\Http\Controllers;

use App\Http\Requests\AccountRecovery\RecoverAccountRequest;
use App\Services\AccountRecoveryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccountRecoveryController extends Controller
{
    public const SentMessage = 'If this email is registered with us, we have sent the details.';

    public function __construct(private AccountRecoveryService $recovery) {}

    public function show(): View
    {
        return view('auth.recovery.request');
    }

    public function store(RecoverAccountRequest $request): RedirectResponse
    {
        if (! $this->recovery->request($request->validated('email'), $request->ip())) {
            return redirect()->route('recovery.show')->withErrors(['email' => 'Too many requests. Please try again in an hour.']);
        }

        return redirect()->route('recovery.show')->with('status', self::SentMessage);
    }
}
