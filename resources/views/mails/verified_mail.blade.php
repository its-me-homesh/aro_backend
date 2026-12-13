@extends('mails.layouts.base')

@section('body')
    <p>Hi {{ $userName }},</p>

    <p>Your email address has been successfully verified.</p>

    <p>Your account is under review, please wait until it’s approved.</p>

    <p>If you have any questions, contact us at <a href="mailto:support@aro.ae">support@aro.ae</a>.</p>
@endsection
