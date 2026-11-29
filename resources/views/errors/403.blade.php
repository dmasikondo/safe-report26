@extends('errors.layout')

@section('code', '403')
@section('headline', 'Access restricted')
@section('message', "You don't have permission to access this resource. Please contact your system administrator if you believe this is an error.")

@section('illustration')
    <defs>
        <pattern id="barrier-stripes" width="24" height="24" patternUnits="userSpaceOnUse" patternTransform="rotate(45)">
            <rect class="f-surface" width="12" height="24" />
        </pattern>
    </defs>
    <path class="f-brand st" d="M240 44c40 22 72 28 100 28v78c0 64-42 106-100 126-58-20-100-62-100-126V72c28 0 60-6 100-28Z" />
    <path class="f-strong" d="M240 66c32 18 58 24 80 24v60c0 52-32 88-80 106-48-18-80-54-80-106V90c22 0 48-6 80-24Z" />
    <path class="s-surface" d="M214 148v-18a26 26 0 0 1 52 0v18" stroke-width="10" fill="none" stroke-linecap="round" />
    <rect class="f-gold st" x="198" y="144" width="84" height="64" rx="12" />
    <circle class="f-ink" cx="240" cy="168" r="9" />
    <rect class="f-ink" x="236" y="172" width="8" height="20" rx="3" />
    <rect class="f-line st" x="96" y="222" width="14" height="64" rx="4" />
    <rect class="f-line st" x="370" y="222" width="14" height="64" rx="4" />
    <rect class="f-danger" x="80" y="226" width="320" height="26" rx="6" />
    <rect x="80" y="226" width="320" height="26" rx="6" fill="url(#barrier-stripes)" />
    <rect class="st" x="80" y="226" width="320" height="26" rx="6" fill="none" />
@endsection
