@extends('mails.layouts.base')

@section('body')
    <p>Hi {{ $userName }},</p>

    <p>Thank you for registering. Please click the button below to verify your email address.</p>

    @if(!empty($buttonLink))
        @include("mails.layouts.button", ["url" => $buttonLink, "text" => $buttonText])
    @endif

    <p>This email verification link will expire in <strong>{{ $expire }}</strong> minutes.</p>

    <p>If you're having trouble clicking the "Verify Email" button, you can also copy and paste this URL into your browser:</p>
    <p><a href="{{ $buttonLink }}">{{ $buttonLink }}</a></p>

    <p>If you did not verify the email, no further action is required.</p>

    <p>If you have any questions, contact us at <a href="mailto:support@aro.ae">support@aro.ae</a>.</p>
@endsection
