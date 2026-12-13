@extends('mails.layouts.base')

@section('body')
    <p>Hi {{ $userName }},</p>

    <p>This is a confirmation that your password was successfully reset.</p>

    <p>If you did not perform this action, please contact our support team immediately.</p>

    <p>If you have any questions, contact us at <a href="mailto:support@aro.ae">support@aro.ae</a>.</p>
@endsection
