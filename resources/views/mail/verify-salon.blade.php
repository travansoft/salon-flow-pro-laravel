<x-mail::message>
# Welcome to Trava Salon

Hi, thanks for registering **{{ $tenant->name }}**. Confirm your email address to activate your account{{ $payNow ? '. You chose to pay now: after confirming, log in and complete your first payment to unlock the account.' : ($fallbackTrialDays === null ? " for your {$trialDays}-day free trial, counted from the day you registered." : ". Your free trial is {$trialDays} days, counted from the day you registered, if a launch offer place is still available when you confirm" . ($fallbackTrialDays > 0 ? ", and {$fallbackTrialDays} days otherwise." : ".")) }}

<x-mail::button :url="$verificationUrl" color="primary">
Confirm email
</x-mail::button>

Your Salon ID is **{{ $tenant->slug }}**. You will need it, together with your username and password, to sign in on the mobile app.

This link expires in 48 hours. If you did not register, you can ignore this email.

Thanks,<br>
Trava Salon
</x-mail::message>
