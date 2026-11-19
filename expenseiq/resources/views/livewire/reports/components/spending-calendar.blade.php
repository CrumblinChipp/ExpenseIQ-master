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

    {{-- Calendar grid: one column per week, one row per weekday --}}
    <div class="overflow-x-auto pb-2">

        <div class="inline-flex gap-1 pr-6">

            {{-- Weekday labels --}}
            <div class="mr-1 flex flex-col gap-1 pt-5 text-[11px] text-gray-400">

                @foreach($weekdayLabels as $label)
                    <div class="h-[14px] leading-[14px]">{{ $label }}</div>
                @endforeach

            </div>

            @foreach($calendar['weeks'] as $week)

                <div class="flex flex-col gap-1">

                    {{-- Month label (it may be wider than the column, which is fine) --}}
                    <div class="h-4 whitespace-nowrap text-[11px] leading-4 text-gray-500">
                        {{ $week['month'] }}
                    </div>

                    @foreach($week['days'] as $day)

                        @if($day === null)

                            <div class="h-[14px] w-[14px]"></div>

                        @else

                            <div
                                title="{{ $day['label'] }}{{ $day['future'] ? '' : ' · ' . ($day['amount'] > 0 ? '₱' . number_format($day['amount'], 2) : 'No spending') }}"
                                class="h-[14px] w-[14px] rounded-[3px] {{ $levelClasses[$day['level']] }} {{ $day['future'] ? 'opacity-40' : '' }}">
                            </div>

                        @endif

                    @endforeach

                </div>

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