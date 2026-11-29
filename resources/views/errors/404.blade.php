@extends('errors.layout')

@section('code', '404')
@section('headline', 'Page not found')
@section('message', "The page you're looking for doesn't exist or has been moved. Check the address and try again.")

@section('illustration')
    <path class="s-brand" d="M48 266c34-26 60 8 92-14M392 250c18-14 30-4 44-16" stroke-width="4" stroke-dasharray="2 12" stroke-linecap="round" fill="none" />
    <path class="f-surface st" d="M138 58h112l40 40v170a10 10 0 0 1-10 10H138a10 10 0 0 1-10-10V68a10 10 0 0 1 10-10Z" />
    <path class="f-softer st" d="M250 58v30a10 10 0 0 0 10 10h30" />
    <rect class="f-soft" x="152" y="96" width="76" height="10" rx="5" />
    <rect class="f-line" x="152" y="122" width="110" height="10" rx="5" />
    <rect class="f-line" x="152" y="146" width="88" height="10" rx="5" />
    <rect class="f-line" x="152" y="170" width="100" height="10" rx="5" />
    <rect class="f-line" x="152" y="194" width="60" height="10" rx="5" />
    <path class="s-gold" d="M338 218l46 46" stroke-width="22" stroke-linecap="round" />
    <circle class="f-soft" cx="296" cy="176" r="60" opacity=".92" />
    <circle class="s-strong" cx="296" cy="176" r="60" stroke-width="12" fill="none" />
    <circle class="st" cx="296" cy="176" r="67" fill="none" />
    <path class="s-surface" d="M268 156a32 32 0 0 1 22-18" stroke-width="6" stroke-linecap="round" fill="none" opacity=".8" />
    <text class="f-strong" x="296" y="200" text-anchor="middle" font-size="68" font-weight="800" font-family="ui-sans-serif, system-ui, sans-serif">?</text>
@endsection

@section('actions')
    @parent
    <a href="{{ route('report.track') }}" class="btn btn-secondary">Track a report</a>
@endsection
