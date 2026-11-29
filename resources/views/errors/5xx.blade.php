@extends('errors.layout')

@section('code', (string) $exception->getStatusCode())
@section('headline', 'Service temporarily unavailable')
@section('message', "We ran into a problem on our side and couldn't complete your request. Please wait a moment and try again.")

@section('illustration')
    <circle class="f-soft" cx="186" cy="168" r="52" />
    <circle class="f-soft" cx="256" cy="132" r="66" />
    <circle class="f-soft" cx="322" cy="174" r="46" />
    <rect class="f-soft" x="140" y="172" width="226" height="48" rx="24" />
    <path class="f-gold st" d="M256 112l54 94H202Z" />
    <rect class="f-ink" x="252" y="142" width="8" height="34" rx="4" />
    <circle class="f-ink" cx="256" cy="190" r="5" />
    <path class="s-brand" d="M196 238l-6 16M244 240l-6 18M296 238l-6 16" stroke-width="5" stroke-linecap="round" />
@endsection
