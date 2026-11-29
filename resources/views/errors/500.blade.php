@extends('errors.layout')

@section('code', '500')
@section('headline', 'Something went wrong')
@section('message', 'An unexpected error occurred on our side. Please try again shortly. If you were submitting a report, check it with your tracking token before submitting it again.')

@section('illustration')
    <circle class="f-line" cx="290" cy="46" r="11" opacity=".7" />
    <circle class="f-line" cx="310" cy="30" r="15" opacity=".5" />
    <rect class="f-strong st" x="168" y="58" width="144" height="216" rx="14" />
    <rect class="f-surface st" x="184" y="76" width="112" height="50" rx="8" />
    <rect class="f-surface st" x="184" y="140" width="112" height="50" rx="8" />
    <rect class="f-surface st" x="184" y="204" width="112" height="50" rx="8" />
    <circle class="f-brand" cx="204" cy="101" r="7" />
    <circle class="f-danger" cx="204" cy="165" r="7" />
    <circle class="f-brand" cx="204" cy="229" r="7" />
    <path class="s-line" d="M226 96h52M226 106h36M226 224h52M226 234h36" stroke-width="5" stroke-linecap="round" />
    <path class="s-ink" d="M232 140l14 14-10 12 16 10-8 14" stroke-width="4" stroke-linejoin="round" stroke-linecap="round" fill="none" />
    <path class="f-gold st" d="M354 66l-22 40h18l-12 34 36-46h-18l14-28Z" />
    <path class="s-gold" d="M118 104l-14-10M112 132H94M126 80l-6-16" stroke-width="5" stroke-linecap="round" />
    <path class="s-ink" d="M312 244c40 0 44 34 82 26" stroke-width="4" fill="none" stroke-linecap="round" />
    <rect class="f-line st" x="392" y="258" width="26" height="20" rx="4" />
    <path class="s-ink" d="M418 262h10M418 274h10" stroke-width="4" stroke-linecap="round" />
@endsection
