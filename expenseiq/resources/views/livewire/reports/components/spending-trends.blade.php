@php
    $panels = [
        'daily' => [
            'title'    => 'Daily Spending',
            'subtitle' => 'Last 30 days',
            'unit'     => 'day',
            'canvas'   => 'dailyChart',
        ],
        'weekly' => [
            'title'    => 'Weekly Spending',
            'subtitle' => 'Last 12 weeks',
            'unit'     => 'week',
            'canvas'   => 'weeklyChart',
        ],
    ];
@endphp

<div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6">

    <div class="mb-6">

        <h2 class="text-3xl font-bold text-[#4D3900]">
            Trends &amp; Patterns
        </h2>

        <p class="mt-1 text-gray-500">
            How your spending moves from day to day and week to week. Lowest ignores days and weeks with no spending.
        </p>

    </div>

    <div class="grid grid-cols-2 gap-6">

        @foreach($panels as $key => $panel)

            @php
                $series = $overview['trends'][$key];

                $tiles = [
                    ['label' => 'Total',                       'amount' => $series['total'],             'note' => $panel['subtitle']],
                    ['label' => 'Average per ' . $panel['unit'], 'amount' => $series['average'],           'note' => null],
                    ['label' => 'Highest',                     'amount' => $series['highest']['amount'], 'note' => $series['highest']['label']],
                    ['label' => 'Lowest',                      'amount' => $series['lowest']['amount'],  'note' => $series['lowest']['label']],
                ];
            @endphp

            <div class="min-w-0 rounded-3xl border border-[#F6E7AF] bg-[#FFFDF5] p-5">

                <h3 class="text-xl font-bold text-[#4D3900]">
                    {{ $panel['title'] }}
                </h3>

                {{-- Quick summary --}}
                <div class="mt-4 grid grid-cols-2 gap-3">

                    @foreach($tiles as $tile)

                        <div class="rounded-2xl bg-[#FFF6DA] px-4 py-3">

                            <p class="text-sm font-bold text-[#7B6100]">{{ $tile['label'] }}</p>

                            <p class="text-xl font-black text-[#4D3900]">
                                ₱{{ number_format($tile['amount'], 2) }}
                            </p>

                            @if($tile['note'])
                                <p class="truncate text-xs text-pink-600">{{ $tile['note'] }}</p>
                            @endif

                        </div>

                    @endforeach

                </div>

                {{-- Line chart --}}
                <div class="mt-5 h-[280px]" wire:ignore>
                    <canvas x-ref="{{ $panel['canvas'] }}"></canvas>
                </div>

            </div>

        @endforeach

    </div>

</div>