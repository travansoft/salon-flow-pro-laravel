<?php

namespace App\Http\Controllers;

use App\Services\EmailConfirmationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailConfirmationController extends Controller
{
    public function __construct(private EmailConfirmationService $confirmation) {}

    public function confirm(Request $request, string $salonId, string $userId, string $hash): View
    {
        $confirmed = $request->hasValidSignature()
            && $this->confirmation->confirm($salonId, (int) $userId, $hash);

        return view('auth.recovery.emailConfirmed', ['confirmed' => $confirmed]);
    }
}
