@php
    // Same palette the old doughnut chart used.
    $palette = ['#F5C000', '#F7B6D2', '#FF9B85', '#F4719B', '#F2EA52'];

    $percent = fn ($value) => rtrim(rtrim(number_format($value, 1), '0'), '.') . '%';
@endphp

<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">

        <div>

            <h1 class="text-[48px] font-extrabold leading-none text-[#4D3900]">
                {{ strtoupper($dashboard['monthLabel']) }}
            </h1>

            <p class="mt-2 text-lg text-[#6C6C6C]">
                {{ now()->format('l, F j') }}
            </p>

        </div>

        <div class="flex items-center gap-3">
            <livewire:dashboard.quick-expense />
            <x-tour-button />
        </div>

    </div>

    <div class="grid grid-cols-12 gap-6">

        {{-- ================= LEFT: summary + today ================= --}}
        <div class="col-span-12 space-y-6 xl:col-span-8">

            {{-- Summary cards --}}
            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

                {{-- Transactions today --}}
                <div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6" data-tour="today-card">
                    <p class="font-semibold text-[#7B6100]">
                        Transactions today
                    </p>

                    <h2 class="mt-3 text-4xl font-black text-[#4D3900]">
                        {{ $dashboard['todayCount'] }}
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        ₱{{ number_format($dashboard['todayTotal'], 2) }} spent today
                    </p>

                </div>

                {{-- Money on hand --}}
                <div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6" data-tour="money-card">

                    <p class="font-semibold text-[#7B6100]">
                        Money on hand
                    </p>

                    <h2 class="mt-3 text-4xl font-black {{ $dashboard['moneyOnHand'] < 0 ? 'text-red-600' : 'text-[#4D3900]' }}">
                        ₱{{ number_format($dashboard['moneyOnHand'], 2) }}
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">
                        @if($dashboard['walletCount'] > 0)
                            Across {{ $dashboard['walletCount'] }} {{ \Illuminate\Support\Str::plural('wallet', $dashboard['walletCount']) }}
                        @else
                            Add a wallet to start tracking
                        @endif
                    </p>

                </div>

                {{-- Spent this month --}}
                <div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6" data-tour="month-card">

                    <p class="font-semibold text-[#7B6100]">
                        Spent this month
                    </p>

                    <h2 class="mt-3 text-4xl font-black text-[#4D3900]">
                        ₱{{ number_format($dashboard['monthSpent'], 2) }}
                    </h2>

                    <p class="mt-2 text-sm text-gray-500">

                        @if($dashboard['monthChange'] === null)

                            No spending last month to compare

                        @elseif($dashboard['monthChange'] > 0)

                            <span class="rounded-full bg-red-100 px-2 py-0.5 font-bold text-red-600">
                                <i class="fa-solid fa-arrow-up text-xs"></i>
                                {{ $percent($dashboard['monthChange']) }}
                            </span>
                            vs last month

                        @elseif($dashboard['monthChange'] < 0)

                            <span class="rounded-full bg-green-100 px-2 py-0.5 font-bold text-green-600">
                                <i class="fa-solid fa-arrow-down text-xs"></i>
                                {{ $percent(abs($dashboard['monthChange'])) }}
                            </span>
                            vs last month

                        @else

                            Same as last month

                        @endif

                    </p>

                </div>

            </div>

            {{-- Today's transactions --}}
            <div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6" data-tour="today-table">

                <div class="mb-4 flex items-center justify-between">

                    <h2 class="text-2xl font-bold text-[#4D3900]">
                        Today's Transactions
                    </h2>

                    <a
                        href="{{ route('expenses.index') }}"
                        class="text-sm font-semibold text-[#7B6100] underline hover:text-[#4D3900]">
                        All expenses
                    </a>

                </div>

                <div class="overflow-x-auto">

                    <table class="min-w-full">

                        <thead>

                            <tr class="border-b border-[#F2C94C] text-left text-[#5D4300]">
                                <th class="py-3 font-bold">Time</th>
                                <th class="font-bold">Expense</th>
                                <th class="font-bold">Wallet</th>
                                <th class="text-right font-bold">Amount</th>
                            </tr>

                        </thead>

                        <tbody>

                            @forelse($dashboard['todayExpenses'] as $expense)

                                <tr
                                    wire:key="today-{{ $expense->id }}"
                                    class="border-b border-[#F6E7AF] transition hover:bg-[#FFFDF5]">

                                    <td class="py-4 text-[#4D3900]">
                                        {{ $expense->created_at->format('h:i A') }}
                                    </td>

                                    <td>

                                        <div class="font-semibold text-[#4D3900]">
                                            {{ $expense->description }}
                                        </div>

                                        <div class="mt-1 flex flex-wrap gap-2">

                                            @foreach($expense->items->pluck('category.category_name')->filter()->unique() as $categoryName)

                                                <span class="inline-flex items-center rounded-full bg-[#FFF2C7] px-3 py-1 text-xs font-semibold text-[#7A5A00]">
                                                    {{ $categoryName }}
                                                </span>

                                            @endforeach

                                            @if($expense->items->count() > 1)
                                                <span class="text-xs text-gray-500">
                                                    {{ $expense->items->count() }} items
                                                </span>
                                            @endif

                                        </div>

                                    </td>

                                    <td class="text-[#4D3900]">
                                        {{ $expense->wallet?->name ?? '-' }}
                                    </td>

                                    <td class="text-right font-bold text-[#B3123A]">
                                        -₱{{ number_format($expense->amount, 2) }}
                                    </td>

                                </tr>

                            @empty

                                <tr>

                                    <td colspan="4" class="py-14 text-center">

                                        <div class="flex flex-col items-center">

                                            <i class="fa-solid fa-receipt mb-3 text-4xl text-[#E5C85C]"></i>

                                            <p class="text-lg font-semibold text-[#6A4B00]">
                                                Nothing spent today
                                            </p>

                                            <p class="mt-1 text-sm text-gray-500">
                                                Use "Quick expense" to log one in a few taps.
                                            </p>

                                        </div>

                                    </td>

                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

            </div>

        </div>

        {{-- ================= RIGHT: breakdown + wallets ================= --}}
        <div class="col-span-12 space-y-6 xl:col-span-4">

            {{-- Expense breakdown --}}
            <div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6" data-tour="breakdown">

                <div class="flex items-center justify-between">

                    <h2 class="text-2xl font-bold text-[#4D3900]">
                        Expense Breakdown
                    </h2>

                    <span class="text-sm text-gray-500">
                        This month
                    </span>

                </div>

                @if(count($dashboard['bubbles']['bubbles']))

                    <svg
                        viewBox="{{ $dashboard['bubbles']['viewBox'] }}"
                        class="mx-auto mt-4 h-[250px] w-full"
                        role="img"
                        aria-label="Share of this month's spending by category">

                        @foreach($dashboard['bubbles']['bubbles'] as $i => $bubble)

                            @php
                                $showName = $bubble['r'] >= 22;
                            @endphp

                            <g wire:key="bubble-{{ $bubble['name'] }}">

                                <title>{{ $bubble['name'] }}: ₱{{ number_format($bubble['value'], 2) }}</title>

                                <circle
                                    cx="{{ $bubble['cx'] }}"
                                    cy="{{ $bubble['cy'] }}"
                                    r="{{ $bubble['r'] }}"
                                    fill="{{ $palette[$i % count($palette)] }}"></circle>

                                <text
                                    x="{{ $bubble['cx'] }}"
                                    y="{{ $bubble['cy'] }}"
                                    dy="{{ $showName ? '-0.05em' : '0.35em' }}"
                                    text-anchor="middle"
                                    font-weight="700"
                                    fill="#4D3900"
                                    font-size="{{ round($bubble['r'] * 0.4, 2) }}">{{ $percent($bubble['percent']) }}</text>

                                @if($showName)
                                    <text
                                        x="{{ $bubble['cx'] }}"
                                        y="{{ round($bubble['cy'] + $bubble['r'] * 0.36, 2) }}"
                                        text-anchor="middle"
                                        fill="#4D3900"
                                        font-size="{{ round($bubble['r'] * 0.2, 2) }}">{{ \Illuminate\Support\Str::limit($bubble['name'], 11, '.') }}</text>
                                @endif

                            </g>

                        @endforeach

                    </svg>

                    {{-- Legend: same order and colors as the bubbles above --}}
                    <ul class="mt-3 flex flex-wrap justify-center gap-x-5 gap-y-2" aria-label="Bubble chart legend">

                        @foreach($dashboard['bubbles']['bubbles'] as $i => $bubble)

                            <li wire:key="legend-{{ $bubble['name'] }}" class="flex items-center gap-2 text-sm text-[#4D3900]">

                                <span
                                    class="h-3 w-3 shrink-0 rounded-full"
                                    style="background: {{ $palette[$i % count($palette)] }}"></span>

                                {{ $bubble['name'] }}

                            </li>

                        @endforeach

                    </ul>

                    @if(count($dashboard['otherCategories']))

                        <h3 class="mt-4 font-bold text-[#4D3900]">
                            Other categories
                        </h3>

                        <ul class="mt-3 space-y-3">

                            @foreach(array_slice($dashboard['otherCategories'], 0, 4) as $j => $other)

                                <li class="flex items-center justify-between text-sm" wire:key="other-{{ $other['name'] }}">

                                    <span class="flex items-center gap-3 text-[#4D3900]">
                                        <span
                                            class="h-3 w-3 rounded-full"
                                            style="background: {{ $palette[(count($dashboard['bubbles']['bubbles']) + $j) % count($palette)] }}"></span>
                                        {{ $other['name'] }}
                                    </span>

                                    <span class="font-semibold text-[#4D3900]">
                                        {{ $percent($other['percent']) }}
                                    </span>

                                </li>

                            @endforeach

                        </ul>

                    @endif

                    <a
                        href="{{ route('reports.index') }}"
                        class="mt-5 block rounded-2xl border border-[#F2C94C] py-2 text-center text-sm font-semibold text-[#6A4B00] transition hover:bg-[#FFF6DA]">
                        See all in Reports
                    </a>

                @else

                    <div class="flex h-52 flex-col items-center justify-center text-center">

                        <i class="fa-solid fa-chart-pie mb-3 text-4xl text-[#E5C85C]"></i>

                        <p class="font-semibold text-[#6A4B00]">
                            No spending this month yet
                        </p>

                        <p class="mt-1 text-sm text-gray-500">
                            Your categories will show up here.
                        </p>

                    </div>

                @endif

            </div>

            {{-- Wallets --}}
            <livewire:dashboard.wallets />

        </div>

    </div>

</div>