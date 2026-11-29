{{--
    <x-report.token-copy :token="$report->tracking_token" />
    <x-report.token-copy :token="$report->tracking_token" size="sm" />

    The tracking token with a copy button. Falls back to selecting the token
    when the clipboard is not available (e.g. Tor Browser's strict settings).
--}}
@props(['token', 'size' => 'lg'])

@php
    $isSmall = $size === 'sm';
@endphp

<div {{ $attributes->class('flex flex-col gap-1.5') }} x-data="{ copied: false }">
    <div class="flex items-center gap-2">
        <code
            x-ref="token"
            @class([
                'select-all rounded-lg border border-zinc-200 bg-zinc-50 font-mono font-bold tracking-widest text-zinc-900 dark:border-zinc-700 dark:bg-zinc-800 dark:text-white',
                'flex-1 px-4 py-3 text-lg' => ! $isSmall,
                'px-2.5 py-1 text-sm' => $isSmall,
            ])
        >{{ $token }}</code>
        <button
            type="button"
            title="Copy token"
            aria-label="Copy tracking token"
            @class([
                'flex shrink-0 items-center justify-center rounded-lg border border-zinc-200 bg-white text-zinc-500 transition-colors hover:border-blue-300 hover:text-blue-600 dark:border-zinc-700 dark:bg-zinc-800 dark:hover:border-blue-700 dark:hover:text-blue-400',
                'size-11' => ! $isSmall,
                'size-8' => $isSmall,
            ])
            @click="
                navigator.clipboard.writeText(@js($token))
                    .then(() => { copied = true; setTimeout(() => copied = false, 2000); })
                    .catch(() => {
                        const range = document.createRange();
                        range.selectNodeContents($refs.token);
                        window.getSelection().removeAllRanges();
                        window.getSelection().addRange(range);
                    });
            "
        >
            <flux:icon.clipboard-document @class(['size-5' => ! $isSmall, 'size-4' => $isSmall]) x-show="!copied" />
            <flux:icon.clipboard-document-check @class(['text-green-500', 'size-5' => ! $isSmall, 'size-4' => $isSmall]) x-show="copied" style="display: none" />
        </button>
    </div>
    <p x-show="copied" style="display: none" class="text-xs font-medium text-green-600 dark:text-green-400" role="status">Copied to clipboard.</p>
</div>
