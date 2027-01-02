@extends('mail.account.layout')

@section('body')
    <p style="margin:0 0 12px">Salon: <strong>{{ $salonName }}</strong></p>
    <a href="{{ $confirmationUrl }}" style="display:inline-block;background:#9F005D;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:10px">Confirm email</a>
    <p style="margin:16px 0 0">This link ends after 48 hours.</p>
@endsection
