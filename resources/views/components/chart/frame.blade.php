{{--
    <x-chart.frame :title="__('Cases by category')" :table="['columns' => [...], 'rows' => [[...], ...]]" :empty="$rows === []">
        …the chart…
    </x-chart.frame>

    The shared shell for every chart: a titled <figure>, an empty state, an
    optional legend slot, and the same numbers as a table under "Show data"
    (for screen readers, exact values and printing).
--}}
@props([
    'title',
    'description' => null,
    'table' => ['columns' => [], 'rows' => []],
    'empty' => false,
    'emptyMessage' => null,
])

<figure {{ $attributes->class('viz flex min-w-0 flex-col gap-3 print:break-inside-avoid') }}>
    <figcaption>
        <span class="block text-sm font-medium text-zinc-900 dark:text-zinc-100">{{ $title }}</span>
        @if ($description)
            <span class="block text-xs text-zinc-500">{{ $description }}</span>
        @endif
    </figcaption>

    @if ($empty)
        <div class="flex min-h-24 items-center justify-center rounded-lg border border-dashed border-zinc-200 px-4 py-6 text-center text-sm text-zinc-500 dark:border-zinc-700">
            {{ $emptyMessage ?? __('Nothing to show for this period.') }}
        </div>
    @else
        {{ $slot }}

        @isset($legend)
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-zinc-600 dark:text-zinc-400">{{ $legend }}</div>
        @endisset

        @if ($table['rows'] !== [])
            <details class="text-xs">
                <summary class="cursor-pointer text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300">{{ __('Show data') }}</summary>
                <div class="mt-2 overflow-x-auto">
                    <table class="w-full text-start tabular-nums">
                        <thead>
                            <tr class="border-b border-zinc-200 dark:border-zinc-700">
                                @foreach ($table['columns'] as $column)
                                    <th scope="col" @class(['py-1 pe-3 font-medium text-zinc-600 dark:text-zinc-400', 'text-start' => $loop->first, 'text-end' => ! $loop->first])>{{ $column }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($table['rows'] as $row)
                                <tr class="border-b border-zinc-100 last:border-0 dark:border-zinc-800">
                                    @foreach ($row as $cell)
                                        @if ($loop->first)
                                            <th scope="row" class="py-1 pe-3 text-start font-normal">{{ $cell }}</th>
                                        @else
                                            <td class="py-1 pe-3 text-end">{{ $cell }}</td>
                                        @endif
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @endif
    @endif
</figure>
