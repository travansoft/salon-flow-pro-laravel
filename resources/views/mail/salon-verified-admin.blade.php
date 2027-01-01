<x-mail::message>
# New salon verified

**{{ $tenant->name }}** has confirmed their email and is now active.

<x-mail::table>
| | |
|:--|:--|
| Salon ID | {{ $tenant->slug }} |
| Owner email | {{ $tenant->owner_email }} |
| Phone | {{ $tenant->phone ?? '—' }} |
| Plan | {{ $tenant->plan?->name ?? '—' }} |
| Signup | {{ $tenant->signup_mode === 'pay_now' ? 'Pay now (awaiting first payment)' : ($tenant->launch_offer_at ? 'Free trial (launch offer)' : 'Free trial') }} |
| Billing | {{ ucfirst((string) $tenant->billing_period) }} |
| Trial ends | {{ $tenant->trial_ends_at?->format('d M Y') ?? '—' }} |
</x-mail::table>

<x-mail::button :url="$reviewUrl" color="primary">
View salon
</x-mail::button>

Trava Salon
</x-mail::message>
