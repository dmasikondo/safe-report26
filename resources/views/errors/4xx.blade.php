@extends('errors.layout')

@section('code', (string) $exception->getStatusCode())
@section('headline', "We couldn't complete that request")
@section('message', "Something about the request wasn't quite right, so it couldn't be completed. Check the address, or return to the homepage and try again.")

@section('illustration')
    <rect class="f-strong st" x="232" y="76" width="16" height="210" rx="4" />
    <path class="f-brand st" d="M248 92h94l24 24-24 24h-94Z" />
    <path class="f-gold st" d="M232 156h-94l-24 24 24 24h94Z" />
    <rect class="f-surface" x="264" y="111" width="56" height="10" rx="5" opacity=".85" />
    <rect class="f-surface" x="152" y="175" width="62" height="10" rx="5" opacity=".85" />
    <circle class="f-gold st" cx="240" cy="70" r="10" />
    <path class="s-brand" d="M86 266c30-18 54 6 84-10M330 258c26-16 46 4 72-12" stroke-width="4" stroke-dasharray="2 12" stroke-linecap="round" fill="none" />
@endsection
