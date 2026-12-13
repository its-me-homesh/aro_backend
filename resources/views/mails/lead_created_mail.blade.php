@extends('mails.layouts.base')
@section('body')
    Hi {{ $userName }},<br><br>

    A lead has been added.
    <br><br>
    First Name: {{ $lead->first_name ?? '' }}<br>
    Last Name: {{ $lead->last_name ?? '' }}<br>
    Mobile: {{ $lead->mobile ?? '' }}<br>
    WhatsApp: {{ $lead->whatsapp ?? '' }}<br>
    Source: {{ $lead->source->name ?? '' }}<br>
    Status: {{ $lead->status->name ?? '' }}<br>
    <br><br>
    @if(!empty($buttonLink))
        @include("mails.layouts.button", ["url" => $buttonLink, "text" => $buttonText])
    @endif
@endsection
