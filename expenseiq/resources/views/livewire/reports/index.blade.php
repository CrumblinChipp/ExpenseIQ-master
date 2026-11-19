<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">

        <div>

            <h1 class="text-[48px] font-extrabold text-[#4D3900] leading-none">
                Analytics
            </h1>

            <p class="text-[#6C6C6C] text-lg mt-2">
                Your spending at a glance
            </p>

        </div>

        <div class="flex items-center gap-4">

            <select
                wire:model.live="year"
                aria-label="Year"
                class="h-16 rounded-2xl border-2 border-black bg-white px-6 text-2xl font-bold
                       hover:bg-gray-50 transition focus:outline-none focus:ring-2 focus:ring-[#F3C400]">

                @foreach($years as $option)
                    <option value="{{ $option }}">{{ $option }}</option>
                @endforeach

            </select>

            <button
                wire:click="openExportModal"
                class="w-48 h-16 rounded-2xl border-2 border-black bg-white
                       text-3xl font-bold hover:bg-gray-50 transition">

                Export

            </button>

        </div>

    </div>

    {{--
        Everything below is rebuilt when the year changes (the wire:key changes),
        which also gives the charts a fresh start with the new year's data.
    --}}
    <div
        wire:key="records-{{ $year }}"
        x-data="recordsCharts(@js(['trends' => $overview['trends'], 'breakdown' => $overview['breakdown']]))"
        class="space-y-6">

        @include('livewire.reports.components.spending-calendar')

        @include('livewire.reports.components.spending-trends')

        @include('livewire.reports.components.category-breakdown')

    </div>

    {{-- Export Modal --}}
    @if($showExportModal)
        @include('livewire.reports.components.export-modal')
    @endif

</div>