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

    <div class="flex flex-wrap items-center justify-end gap-4">

        {{-- Category filter --}}
        <div
            x-data="{ open: false }"
            x-on:click.outside="open = false"
            x-on:keydown.escape.window="open = false"
            class="relative">

            <button
                type="button"
                x-on:click="open = ! open"
                aria-haspopup="true"
                x-bind:aria-expanded="open"
                class="flex h-16 items-center gap-3 rounded-2xl border-2 border-black bg-white px-6 text-2xl font-bold
                    hover:bg-gray-50 transition focus:outline-none focus:ring-2 focus:ring-[#F3C400]">

                <i class="fa-solid fa-filter text-xl"></i>

                @if($allSelected)
                    All categories
                @elseif($selectedCount === 0)
                    No categories
                @else
                    {{ $selectedCount }} of {{ $categories->count() }} categories
                @endif

                <i class="fa-solid fa-chevron-down text-sm"></i>

            </button>

            <div
                x-show="open"
                x-transition
                style="display: none;"
                class="absolute right-0 z-30 mt-2 w-80 rounded-2xl border-2 border-[#F3C400] bg-white p-2 shadow-lg">

                {{-- All --}}
                <label class="flex cursor-pointer items-center gap-3 rounded-xl px-4 py-3 font-bold text-[#4D3900] hover:bg-[#FFF6DA]">

                    <input
                        type="checkbox"
                        x-bind:checked="$wire.selectedCategories.length === {{ $categories->count() }}"
                        x-effect="$el.indeterminate = $wire.selectedCategories.length > 0 && $wire.selectedCategories.length < {{ $categories->count() }}"
                        x-on:change="$wire.toggleAllCategories()"
                        class="h-5 w-5 accent-[#F5C000]">

                    All categories

                </label>

                <div class="my-1 border-t border-[#F6E7AF]"></div>

                <div class="max-h-72 overflow-y-auto">

                    @foreach($categories as $category)

                        <label
                            wire:key="filter-{{ $category->id }}"
                            class="flex cursor-pointer items-center gap-3 rounded-xl px-4 py-2.5 text-[#4D3900] hover:bg-[#FFF6DA]">

                            <input
                                type="checkbox"
                                wire:model.live.debounce.300ms="selectedCategories"
                                value="{{ $category->id }}"
                                class="h-5 w-5 accent-[#F5C000]">

                            <span class="truncate">{{ $category->category_name }}</span>

                        </label>

                    @endforeach

                </div>

            </div>

        </div>

        {{-- keep your existing Year <select> and Export <button> here, unchanged --}}

    </div>

    </div>

    {{--
        Everything below is rebuilt when the year changes (the wire:key changes),
        which also gives the charts a fresh start with the new year's data.
    --}}
    <div
        wire:key="records-{{ $year }}-{{ $filterKey }}"
        x-data="recordsCharts(@js(['trends' => $overview['trends'], 'breakdown' => $overview['breakdown']]))"
        class="space-y-6">

        <div data-tour="spending-calendar">
            @include('livewire.reports.components.spending-calendar')
        </div>

        <div data-tour="spending-trends">
            @include('livewire.reports.components.spending-trends')
        </div>

        <div data-tour="category-breakdown">
            @include('livewire.reports.components.category-breakdown')
        </div>

    </div>

    {{-- Export Modal --}}
    @if($showExportModal)
        @include('livewire.reports.components.export-modal')
    @endif

</div>