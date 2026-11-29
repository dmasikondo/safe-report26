@extends('errors.layout')

@section('code', '401')
@section('headline', 'Sign-in required')
@section('message', 'You need to sign in to view this page. If you are a staff member, log in with your account and try again.')

@section('illustration')
    <path class="s-strong" d="M240 28v46" stroke-width="8" stroke-linecap="round" />
    <rect class="f-surface st" x="166" y="70" width="148" height="204" rx="16" />
    <rect class="f-line" x="220" y="84" width="40" height="8" rx="4" />
    <circle class="f-softer" cx="240" cy="144" r="34" />
    <circle class="f-brand" cx="240" cy="134" r="13" />
    <path class="f-brand" d="M214 168a26 20 0 0 1 52 0Z" />
    <rect class="f-line" x="196" y="196" width="88" height="10" rx="5" />
    <rect class="f-line" x="212" y="218" width="56" height="10" rx="5" />
    <circle class="f-gold st" cx="320" cy="236" r="38" />
    <circle class="f-ink" cx="320" cy="228" r="9" />
    <path class="f-ink" d="M314 232l-4 22h20l-4-22Z" />
    <circle class="s-strong" cx="96" cy="190" r="18" stroke-width="10" fill="none" />
    <path class="s-strong" d="M114 190h44M146 190v12M156 190v9" stroke-width="10" stroke-linecap="round" fill="none" />
@endsection

@section('actions')
    @parent
    <a href="{{ route('login') }}" class="btn btn-secondary">Staff login</a>
@endsection
