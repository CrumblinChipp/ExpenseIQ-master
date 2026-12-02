@props(['page'])

@php
    $steps = config("tours.{$page}.steps", []);

    $tour = [
        'steps'   => $steps,
        'seen'    => in_array($page, auth()->user()->tours_seen ?? [], true),
        'markUrl' => route('tour.seen', $page),
        'csrf'    => csrf_token(),
    ];
@endphp

@if($steps)

<div
    x-data="pageTour(@js($tour))"
    x-on:start-tour.window="start()"
    x-on:keydown.window="onKey($event)">

    <div x-show="active" style="display: none;">

        {{-- Catches clicks so the page cannot be used while the tour is open --}}
        <div class="fixed inset-0 z-[70]"></div>

        {{-- Spotlight: its huge shadow dims everything except the highlighted element --}}
        <div
            class="pointer-events-none fixed z-[71] rounded-2xl border-2 border-[#F5C000]"
            x-bind:class="animate ? 'transition-all duration-300 ease-out' : ''"
            x-bind:style="spotStyle"></div>

        {{-- Popover --}}
        <div
            x-ref="popover"
            role="dialog"
            aria-modal="true"
            x-bind:aria-label="step.title"
            x-bind:style="popStyle"
            class="fixed z-[72] w-[340px] max-w-[calc(100vw-2rem)] rounded-[24px] border-2 border-[#F3C400] bg-white p-5 shadow-2xl">

            <div class="flex items-center justify-between">

                <p
                    class="text-xs font-bold uppercase tracking-wide text-pink-600"
                    x-text="'Step ' + (index + 1) + ' of ' + steps.length"></p>

                <button
                    type="button"
                    x-on:click="finish()"
                    title="Close tour"
                    class="flex h-7 w-7 items-center justify-center rounded-full text-gray-400 transition hover:bg-gray-100">
                    <i class="fa-solid fa-xmark"></i>
                </button>

            </div>

            <h3 class="mt-2 text-xl font-bold text-[#5D4300]" x-text="step.title"></h3>

            <p class="mt-2 text-sm leading-6 text-[#6C6C6C]" x-text="step.body"></p>

            <div class="mt-5 flex items-center justify-between">

                <button
                    type="button"
                    x-on:click="finish()"
                    class="text-sm font-semibold text-gray-500 transition hover:text-[#4D3900]">
                    Skip tour
                </button>

                <div class="flex gap-2">

                    <button
                        type="button"
                        x-show="index > 0"
                        x-on:click="prev()"
                        class="rounded-xl border border-gray-300 px-4 py-2 text-sm font-semibold transition hover:bg-gray-100">
                        Back
                    </button>

                    <button
                        type="button"
                        x-ref="next"
                        x-on:click="next()"
                        x-text="isLast ? 'Done' : 'Next'"
                        class="rounded-xl bg-[#F5C000] px-5 py-2 text-sm font-semibold text-[#4D3900] transition hover:bg-yellow-400"></button>

                </div>

            </div>

        </div>

    </div>

</div>

@endif