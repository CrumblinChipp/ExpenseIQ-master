<div x-data="quickExpense()" x-on:keydown.window="onKey($event)">

    {{-- Button (top right of the dashboard) --}}
    <button
        type="button"
        x-on:click="openModal()"
        data-tour="quick-expense"
        class="flex items-center gap-2 rounded-2xl bg-[#F5C000] px-6 py-3 font-bold text-[#4D3900] shadow-sm transition hover:bg-yellow-400">

        <i class="fa-solid fa-bolt"></i>
        Quick expense

    </button>

    {{-- Modal --}}
    <div
        x-show="open"
        style="display: none;"
        x-on:click.self="close()"
        role="dialog"
        aria-modal="true"
        aria-label="Quick expense"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm">

        <div class="max-h-[92vh] w-full max-w-3xl overflow-y-auto rounded-[32px] bg-white p-8 shadow-2xl">

            {{-- Header --}}
            <div class="flex items-center justify-between">

                <h2 class="text-3xl font-bold text-[#5D4300]">
                    Quick expense
                </h2>

                <button
                    type="button"
                    x-on:click="close()"
                    title="Close"
                    class="flex h-10 w-10 items-center justify-center rounded-full transition hover:bg-gray-100">

                    <i class="fa-solid fa-xmark text-xl text-gray-500"></i>

                </button>

            </div>

            <div class="mt-6 grid grid-cols-1 gap-8 md:grid-cols-2">

                {{-- ============ LEFT: amount + keypad ============ --}}
                <div>

                    <div class="rounded-2xl bg-[#FFF6DA] px-6 py-5 text-right">

                        <span class="text-2xl font-semibold text-[#8A6A00]">₱</span>
                        <span class="ml-1 text-5xl font-extrabold text-[#4D3900]" x-text="display"></span>

                    </div>

                    <div class="mt-4 grid grid-cols-3 gap-3">

                        <template x-for="key in ['1','2','3','4','5','6','7','8','9','.','0','back']" x-bind:key="key">

                            <button
                                type="button"
                                x-on:click="press(key)"
                                x-bind:aria-label="key === 'back' ? 'Delete' : key"
                                class="h-16 rounded-2xl border border-[#F2C94C] bg-white text-2xl font-bold text-[#4D3900] transition hover:bg-[#FFF6DA] active:scale-95">

                                <span x-show="key !== 'back'" x-text="key"></span>
                                <i x-show="key === 'back'" style="display: none;" class="fa-solid fa-delete-left"></i>

                            </button>

                        </template>

                    </div>

                </div>

                {{-- ============ RIGHT: category, what for, wallet ============ --}}
                <div class="space-y-5">

                    {{-- Category --}}
                    <div>

                        <p class="mb-2 font-semibold text-[#4D3900]">Category</p>

                        <div class="grid max-h-48 grid-cols-2 gap-2 overflow-y-auto pr-1">

                            <template x-for="c in categories" x-bind:key="c.id">

                                <button
                                    type="button"
                                    x-on:click="pickCategory(c)"
                                    x-text="c.name"
                                    class="truncate rounded-xl border px-3 py-2.5 text-left text-sm font-semibold text-[#4D3900] transition"
                                    x-bind:class="categoryId === c.id
                                        ? 'border-[#F5C000] bg-[#F5C000]'
                                        : 'border-[#F2C94C] bg-white hover:bg-[#FFF6DA]'">
                                </button>

                            </template>

                        </div>

                    </div>

                    {{-- What for? (only for categories that have options) --}}
                    <div x-show="contextOptions.length" style="display: none;">

                        <p class="mb-2 font-semibold text-[#4D3900]">
                            What for? <span class="font-normal text-gray-500">(optional)</span>
                        </p>

                        <div class="flex flex-wrap gap-2">

                            <template x-for="option in contextOptions" x-bind:key="option">

                                <button
                                    type="button"
                                    x-on:click="pickContext(option)"
                                    x-text="option"
                                    class="rounded-full border px-4 py-1.5 text-sm font-semibold text-[#4D3900] transition"
                                    x-bind:class="context === option
                                        ? 'border-[#F4719B] bg-[#F7B6D2]'
                                        : 'border-[#F2C94C] bg-white hover:bg-[#FFF6DA]'">
                                </button>

                            </template>

                        </div>

                    </div>

                    {{-- Wallet --}}
                    <div x-show="wallets.length" style="display: none;">

                        <p class="mb-2 font-semibold text-[#4D3900]">Pay from</p>

                        <div class="flex flex-wrap gap-2">

                            <template x-for="w in wallets" x-bind:key="w.id">

                                <button
                                    type="button"
                                    x-on:click="walletId = w.id"
                                    x-text="w.name"
                                    class="rounded-full border px-4 py-1.5 text-sm font-semibold text-[#4D3900] transition"
                                    x-bind:class="walletId === w.id
                                        ? 'border-[#F5C000] bg-[#F5C000]'
                                        : 'border-[#F2C94C] bg-white hover:bg-[#FFF6DA]'">
                                </button>

                            </template>

                        </div>

                    </div>

                </div>

            </div>

            {{-- Error --}}
            <p
                x-show="error"
                style="display: none;"
                x-text="error"
                class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-sm text-red-600"></p>

            {{-- Footer --}}
            <div class="mt-8 flex justify-end gap-4">

                <button
                    type="button"
                    x-on:click="close()"
                    class="rounded-2xl border border-gray-300 px-8 py-3 font-semibold transition hover:bg-gray-100">
                    Cancel
                </button>

                <button
                    type="button"
                    x-on:click="save()"
                    x-bind:disabled="busy"
                    class="rounded-2xl bg-[#F5C000] px-8 py-3 font-semibold text-[#4D3900] transition hover:bg-yellow-400 disabled:cursor-not-allowed disabled:opacity-50">

                    <span x-show="!busy">Save expense</span>
                    <span x-show="busy" style="display: none;">Saving...</span>

                </button>

            </div>

        </div>

    </div>

</div>