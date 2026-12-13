@extends('mails.layouts.base')
@section('body')
    Hi {{ $userName }},<br><br>

    {{ $event->title }}
    <br><br>
    Description: {{ $event->description ?? '' }}<br>
    Location: {{ $event->location ?? '' }}<br>
    @if(!empty($event->start_date_time))
        Start Time: {{ \Carbon\Carbon::parse($event->start_date_time)->format('d M, Y h:i A') }}<br>
    @endif
    @if(!empty($event->end_date_time))
        End Time: {{ \Carbon\Carbon::parse($event->end_date_time)->format('d M, Y h:i A') }}<br>
    @endif
    <br><br>
    @if(!empty($buttonLink))
        @include("mails.layouts.button", ["url" => $buttonLink, "text" => $buttonText])
    @endif
@endsection
