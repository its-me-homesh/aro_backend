@extends('mails.layouts.base')
@section('body')
    Hi {{ $userName }},<br><br>

    Listing {{ $refNumber }} as been successfully {{ $status }}.
    <br><br>
    @if(!empty($buttonLink))
        @include("mails.layouts.button", ["url" => $buttonLink, "text" => $buttonText])
    @endif
@endsection
