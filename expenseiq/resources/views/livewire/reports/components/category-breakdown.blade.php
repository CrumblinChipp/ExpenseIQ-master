@php
    $breakdown = $overview['breakdown'];
    $categoryCount = count($breakdown['categories']);

    // Both charts share one height so the category bars line up with the monthly chart.
    $chartHeight = max(380, $categoryCount * 36 + 40);
@endphp

<div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6">

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">

        <div>

            <h2 class="text-3xl font-bold text-[#4D3900]">
                Spending by Category
            </h2>

            <p class="mt-1 text-gray-500">
                Monthly totals for {{ $year }}, split by category. Click a category to hide or show it.
            </p>

        </div>

        <div class="text-right">
            <p class="text-sm font-bold text-[#7B6100]">{{ $year }} total</p>
            <p class="text-2xl font-black text-[#4D3900]">₱{{ number_format($breakdown['total'], 2) }}</p>
        </div>

    </div>

    @if($categoryCount === 0)

        <div class="flex h-52 items-center justify-center rounded-2xl bg-[#FFFDF5] px-6 text-center">
            <p class="text-gray-400">
                @if($selectedCount === 0)
                    No categories selected. Tick at least one category in the filter above.
                @elseif(! $allSelected)
                    No spending recorded in {{ $year }} for the selected categories.
                @else
                    No spending recorded in {{ $year }}. Add an expense to see it here.
                @endif
            </p>
        </div>

    @else

        <div class="grid grid-cols-12 gap-6">

            {{-- Totals per category (also the legend for the chart on the right) --}}
            <div class="col-span-4 min-w-0" wire:ignore>
                <div style="height: {{ $chartHeight }}px">
                    <canvas x-ref="categoryChart"></canvas>
                </div>
            </div>

            {{-- Months, each bar split by category --}}
            <div class="col-span-8 min-w-0" wire:ignore>
                <div style="height: {{ $chartHeight }}px">
                    <canvas x-ref="monthlyChart"></canvas>
                </div>
            </div>

        </div>

    @endif

</div>