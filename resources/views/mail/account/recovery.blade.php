@extends('mail.account.layout')

@section('body')
    @foreach($accounts as $account)
        <div style="border:1px solid #E9DCE3;border-radius:12px;padding:16px;margin-bottom:14px">
            <div style="font-weight:bold;font-size:16px;margin-bottom:6px">{{ $account['salon_name'] }}</div>
            <div>Salon ID: <strong>{{ $account['salon_id'] }}</strong></div>
            <div>User name: <strong>{{ $account['username'] }}</strong></div>
            <a href="{{ $account['url'] }}" style="display:inline-block;margin-top:12px;background:#9F005D;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:10px">Set a new password</a>
        </div>
    @endforeach
    <p style="margin:16px 0 0">Each button works once and ends after {{ $linkMinutes }} minutes. Your password stays as it is until you save a new one. If you did not ask for this mail, you can ignore it.</p>
@endsection
