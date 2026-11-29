<x-mail::message>
# Your access ends soon

Access for **{{ $tenant->name }}** ends on **{{ $validUntil }}** ({{ $daysLeft }} {{ $daysLeft === 1 ? 'day' : 'days' }} left). After that the account becomes read-only until it is renewed.

<x-mail::button :url="$renewUrl" color="primary">
View subscription and renew
</x-mail::button>

Thanks,<br>
Trava Salon
</x-mail::message>
