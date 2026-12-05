@php
    $calendar = $overview['calendar'];

    // Full class names, so Tailwind can find them. 0 = nothing spent, 4 = heaviest spending days.
    $levelClasses = [
        0 => 'bg-[#EDE9DA]',
        1 => 'bg-[#FCE9A0]',
        2 => 'bg-[#F5C000]',
        3 => 'bg-[#C98A00]',
        4 => 'bg-[#6B4500]',
    ];

    $weekdayLabels = ['', 'Mon', '', 'Wed', '', 'Fri', ''];
@endphp

<div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6">

    {{-- Heading + quick numbers --}}
    <div class="mb-6 flex flex-wrap items-start justify-between gap-6">

        <div>

            <h2 class="text-3xl font-bold text-[#4D3900]">
                Spending Calendar
            </h2>

            <p class="mt-1 text-gray-500">
                The darker the day, the more you spent.
            </p>

        </div>

        <div class="flex gap-8 text-right">

            <div>
                <p class="text-sm font-bold text-[#7B6100]">{{ $year }} total</p>
                <p class="text-2xl font-black text-[#4D3900]">₱{{ number_format($calendar['total'], 2) }}</p>
            </div>

            <div>
                <p class="text-sm font-bold text-[#7B6100]">Days with spending</p>
                <p class="text-2xl font-black text-[#4D3900]">{{ $calendar['active_days'] }}</p>
            </div>

            <div>
                <p class="text-sm font-bold text-[#7B6100]">Biggest day</p>
                <p class="text-2xl font-black text-[#4D3900]">
                    {{ $calendar['busiest'] ? '₱' . number_format($calendar['busiest']['amount'], 2) : '—' }}
                </p>
                @if($calendar['busiest'])
                    <p class="text-xs text-pink-600">{{ $calendar['busiest']['label'] }}</p>
                @endif
            </div>

        </div>

    </div>

    {{-- Calendar grid: row 1 = month labels, rows 2-8 = Sun..Sat, column 1 = weekday labels,
        then one column per week. Every label shares a row or column track with the squares
        it describes, so they cannot drift out of line. --}}
    <div class="overflow-x-auto pb-2">

        <div
            class="inline-grid gap-1 pr-6"
            style="grid-template-columns: auto repeat({{ count($calendar['weeks']) }}, 14px); grid-template-rows: 16px repeat(7, 14px);">

            {{-- Weekday labels --}}
            @foreach($weekdayLabels as $row => $label)
                @if($label !== '')
                    <div
                        class="pr-1 text-right text-[11px] leading-[14px] text-gray-400"
                        style="grid-column: 1; grid-row: {{ $row + 2 }};">
                        {{ $label }}
                    </div>
                @endif
            @endforeach

            @foreach($calendar['weeks'] as $col => $week)

                {{-- Month label: starts above its column and may run into the empty space to the right --}}
                @if($week['month'] !== '')
                    <div
                        class="whitespace-nowrap text-[11px] leading-4 text-gray-500"
                        style="grid-column: {{ $col + 2 }}; grid-row: 1;">
                        {{ $week['month'] }}
                    </div>
                @endif

                {{-- Days --}}
                @foreach($week['days'] as $row => $day)

                    @if($day !== null)

                        <div
                            title="{{ $day['label'] }}{{ $day['future'] ? '' : ' · ' . ($day['amount'] > 0 ? '₱' . number_format($day['amount'], 2) : 'No spending') }}"
                            style="grid-column: {{ $col + 2 }}; grid-row: {{ $row + 2 }};"
                            class="rounded-[3px] {{ $levelClasses[$day['level']] }} {{ $day['future'] ? 'opacity-40' : '' }}">
                        </div>

                    @endif

                @endforeach

            @endforeach

        </div>

    </div>

    {{-- Legend --}}
    <div class="mt-4 flex items-center justify-between gap-4">

        <p class="text-sm text-gray-500">
            @if($calendar['active_days'] === 0)
                No spending recorded in {{ $year }} yet.
            @else
                Hover over a day to see its total.
            @endif
        </p>

        <div class="flex items-center gap-1.5 text-xs text-gray-500">

            <span class="mr-1">Less</span>

            @foreach($levelClasses as $class)
                <div class="h-[14px] w-[14px] rounded-[3px] {{ $class }}"></div>
            @endforeach

            <span class="ml-1">More</span>

        </div>

    </div>

</div>