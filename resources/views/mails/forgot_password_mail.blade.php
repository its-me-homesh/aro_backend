@extends('mails.layouts.base')
@section('body')
    Hi {{ $userName }},<br><br>

    Click the button below to reset your password.
    @if(!empty($buttonLink))
        @include("mails.layouts.button", ["url" => $buttonLink, "text" => $buttonText])
    @endif
    <br><br>
    This password reset link will expire in {{ $expire }} minutes.
    <br><br>
    If you did not request a password reset, no further action is required.
    <br><br>
    If you're having trouble clicking the "Reset Password" button, copy and paste the URL below into your web browser:
    <a href="{{ $buttonLink }}">{{ $buttonLink }}</a>
@endsection
