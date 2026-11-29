@extends('errors.layout')

@section('code', '419')
@section('headline', 'Page expired')
@section('message', 'Your session timed out for security reasons and nothing was submitted. Go back, reload the page and try again.')

@section('illustration')
    <rect class="f-surface st" x="104" y="66" width="164" height="210" rx="14" />
    <rect class="f-brand" x="126" y="90" width="84" height="12" rx="6" />
    <rect class="f-softer st" x="126" y="118" width="120" height="24" rx="6" stroke-width="2" />
    <rect class="f-softer st" x="126" y="154" width="120" height="24" rx="6" stroke-width="2" />
    <rect class="f-softer st" x="126" y="190" width="120" height="24" rx="6" stroke-width="2" />
    <rect class="f-line" x="126" y="232" width="72" height="26" rx="8" />
    <rect class="f-gold-strong st" x="288" y="76" width="88" height="16" rx="6" />
    <rect class="f-gold-strong st" x="288" y="252" width="88" height="16" rx="6" />
    <path class="f-surface st" d="M300 92h64c0 48-26 58-26 80s26 32 26 80h-64c0-48 26-58 26-80s-26-32-26-80Z" />
    <path class="f-gold" d="M312 108h40c-4 26-16 38-20 48-4-10-16-22-20-48Z" />
    <path class="s-gold" d="M332 158v70" stroke-width="3" stroke-dasharray="4 6" stroke-linecap="round" />
    <path class="f-gold" d="M308 248c8-22 40-22 48 0Z" />
    <path class="s-brand" d="M396 132a40 40 0 0 1 0 80M410 118a60 60 0 0 1 0 108" stroke-width="4" stroke-linecap="round" fill="none" opacity=".6" />
@endsection

@section('actions')
    <a href="{{ url()->previous(route('home')) }}" class="btn btn-primary">
        <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M15.31 4.69a7 7 0 1 0 1.65 7.28 1 1 0 1 0-1.89-.66A5 5 0 1 1 13.9 6.1L12 8h5V3l-1.69 1.69Z" clip-rule="evenodd"/></svg>
        Go back and reload
    </a>
    <a href="{{ route('home') }}" class="btn btn-secondary">Return to home</a>
@endsection
