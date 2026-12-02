<div
    x-data="addMoneyKeypad(@js(config('wallets.sources')))"
    data-tour="wallets"
    class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6">

    {{-- Header --}}
    <div class="flex items-center justify-between">

        <h2 class="text-2xl font-bold text-[#4D3900]">
            Wallets
        </h2>

        <button
            type="button"
            wire:click="openCreate"
            class="flex items-center gap-2 rounded-xl border border-[#F2C94C] bg-[#FFF6DA] px-4 py-2 text-sm font-semibold text-[#6A4B00] transition hover:bg-[#FFEFC2]">

            <i class="fa-solid fa-plus"></i>
            Add

        </button>

    </div>

    {{-- List --}}
    @forelse($wallets as $wallet)

        <div
            wire:key="wallet-{{ $wallet->id }}"
            class="mt-4 flex items-center gap-4 {{ $loop->first ? '' : 'border-t border-[#F6E7AF] pt-4' }}">

            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#FFF2C7]">
                <i class="fa-solid {{ $wallet->iconClass() }} text-[#7A5A00]"></i>
            </div>

            <div class="min-w-0 flex-1">

                <p class="truncate font-semibold text-[#4D3900]">
                    {{ $wallet->name }}
                </p>

                <p class="text-xs text-gray-500">
                    {{ $wallet->typeLabel() }}
                </p>

            </div>

            <p class="shrink-0 font-bold {{ $wallet->balance < 0 ? 'text-red-600' : 'text-[#4D3900]' }}">
                ₱{{ number_format($wallet->balance, 2) }}
            </p>

            <button
                type="button"
                x-on:click="openModal({{ $wallet->id }}, @js($wallet->name), {{ (float) $wallet->balance }})"
                title="Add money"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#DDF3D0] transition hover:bg-[#BFE8A8]">

                <i class="fa-solid fa-plus text-sm text-[#2F6B1F]"></i>

            </button>

            <button
                type="button"
                wire:click="openEdit({{ $wallet->id }})"
                title="Edit wallet"
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#FFEFC2] transition hover:bg-[#FFD95C]">

                <i class="fa-solid fa-pen text-sm text-[#6A4B00]"></i>

            </button>

        </div>

    @empty

        <div class="flex flex-col items-center px-2 py-8 text-center">

            <i class="fa-solid fa-wallet mb-3 text-4xl text-[#E5C85C]"></i>

            <p class="font-semibold text-[#6A4B00]">
                No wallets yet
            </p>

            <p class="mt-1 text-sm text-gray-500">
                Add your cash, a bank account or an e-wallet to see how much you have.
            </p>

        </div>

    @endforelse

    {{-- Add / edit form --}}
    @if($showForm)

        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm">

            <div class="w-full max-w-md rounded-[32px] bg-white p-8 shadow-2xl">

                <h2 class="text-2xl font-bold text-[#5D4300]">
                    {{ $editingId ? 'Edit wallet' : 'Add wallet' }}
                </h2>

                <form wire:submit="save" class="mt-6 space-y-5">

                    {{-- Name --}}
                    <div>

                        <label class="mb-2 block font-semibold text-[#4D3900]">
                            Name
                        </label>

                        <input
                            type="text"
                            wire:model="name"
                            maxlength="40"
                            placeholder="e.g. Cash, BDO, GCash"
                            class="w-full rounded-2xl border border-gray-300 px-5 py-3 outline-none transition focus:border-[#F2C94C]">

                        @error('name')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror

                    </div>

                    {{-- Type --}}
                    <div>

                        <label class="mb-2 block font-semibold text-[#4D3900]">
                            Type
                        </label>

                        <div class="flex flex-wrap gap-2">

                            @foreach($types as $key => $info)

                                <button
                                    type="button"
                                    wire:click="$set('type', '{{ $key }}')"
                                    class="rounded-full border px-4 py-2 text-sm font-semibold text-[#4D3900] transition
                                        {{ $type === $key ? 'border-[#F5C000] bg-[#F5C000]' : 'border-[#F2C94C] bg-white hover:bg-[#FFF6DA]' }}">

                                    <i class="fa-solid {{ $info['icon'] }} mr-1"></i>
                                    {{ $info['label'] }}

                                </button>

                            @endforeach

                        </div>

                        @error('type')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror

                    </div>

                    {{-- Balance --}}
                    <div>

                        <label class="mb-2 block font-semibold text-[#4D3900]">
                            {{ $editingId ? 'Current balance' : 'How much is in it now?' }}
                        </label>

                        <input
                            type="number"
                            step="0.01"
                            wire:model="balance"
                            placeholder="0.00"
                            class="w-full rounded-2xl border border-gray-300 px-5 py-3 outline-none transition focus:border-[#F2C94C]">

                        @error('balance')
                            <p class="mt-2 text-sm text-red-500">{{ $message }}</p>
                        @enderror

                    </div>

                    {{-- Buttons --}}
                    <div class="flex items-center justify-between pt-2">

                        <div>

                            @if($editingId)

                                <button
                                    type="button"
                                    wire:click="delete"
                                    wire:confirm="Delete this wallet? Your past expenses stay, but they will no longer be linked to it."
                                    class="rounded-2xl px-4 py-3 font-semibold text-red-600 transition hover:bg-red-50">
                                    Delete
                                </button>

                            @endif

                        </div>

                        <div class="flex gap-3">

                            <button
                                type="button"
                                wire:click="closeForm"
                                class="rounded-2xl border border-gray-300 px-6 py-3 font-semibold transition hover:bg-gray-100">
                                Cancel
                            </button>

                            <button
                                type="submit"
                                class="rounded-2xl bg-[#F5C000] px-6 py-3 font-semibold text-[#4D3900] transition hover:bg-yellow-400">
                                Save
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </div>

    @endif

    {{-- Add money (keypad) --}}
    <div
        x-show="open"
        style="display: none;"
        x-on:click.self="close()"
        x-on:keydown.window="onKey($event)"
        role="dialog"
        aria-modal="true"
        aria-label="Add money"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4 backdrop-blur-sm">

        <div class="max-h-[92vh] w-full max-w-md overflow-y-auto rounded-[32px] bg-white p-8 shadow-2xl">

            {{-- Header --}}
            <div class="flex items-start justify-between">

                <div>

                    <h2 class="text-2xl font-bold text-[#5D4300]">
                        Add money
                    </h2>

                    <p class="text-sm text-gray-500">
                        to <span class="font-semibold text-[#4D3900]" x-text="walletName"></span>
                    </p>

                </div>

                <button
                    type="button"
                    x-on:click="close()"
                    title="Close"
                    class="flex h-10 w-10 items-center justify-center rounded-full transition hover:bg-gray-100">

                    <i class="fa-solid fa-xmark text-xl text-gray-500"></i>

                </button>

            </div>

            {{-- Amount --}}
            <div class="mt-5 rounded-2xl bg-[#EAF7E2] px-6 py-5 text-right">

                <span class="text-2xl font-semibold text-[#2F6B1F]">+₱</span>
                <span class="ml-1 text-5xl font-extrabold text-[#24501A]" x-text="display"></span>

            </div>

            <p class="mt-2 text-right text-sm text-gray-500">
                New balance: ₱<span class="font-semibold text-[#4D3900]" x-text="newBalance"></span>
            </p>

            {{-- Keypad --}}
            <div class="mt-4 grid grid-cols-3 gap-3">

                <template x-for="key in ['1','2','3','4','5','6','7','8','9','.','0','back']" x-bind:key="key">

                    <button
                        type="button"
                        x-on:click="press(key)"
                        x-bind:aria-label="key === 'back' ? 'Delete' : key"
                        class="h-14 rounded-2xl border border-[#F2C94C] bg-white text-2xl font-bold text-[#4D3900] transition hover:bg-[#FFF6DA] active:scale-95">

                        <span x-show="key !== 'back'" x-text="key"></span>
                        <i x-show="key === 'back'" style="display: none;" class="fa-solid fa-delete-left"></i>

                    </button>

                </template>

            </div>

            {{-- Where is it from? --}}
            <div class="mt-5">

                <label class="mb-2 block font-semibold text-[#4D3900]">
                    Where is it from? <span class="font-normal text-gray-500">(optional)</span>
                </label>

                <input
                    type="text"
                    x-model="source"
                    maxlength="60"
                    autocomplete="off"
                    placeholder="e.g. Salary, allowance, gift"
                    class="w-full rounded-2xl border border-gray-300 px-5 py-3 outline-none transition focus:border-[#F2C94C]">

                <div class="mt-3 flex flex-wrap gap-2">

                    <template x-for="option in suggestions" x-bind:key="option">

                        <button
                            type="button"
                            x-on:click="pickSource(option)"
                            x-text="option"
                            class="rounded-full border px-4 py-1.5 text-sm font-semibold text-[#4D3900] transition"
                            x-bind:class="source === option
                                ? 'border-[#F4719B] bg-[#F7B6D2]'
                                : 'border-[#F2C94C] bg-white hover:bg-[#FFF6DA]'">
                        </button>

                    </template>

                </div>

            </div>

            {{-- Error --}}
            <p
                x-show="error"
                style="display: none;"
                x-text="error"
                class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-3 text-sm text-red-600"></p>

            {{-- Footer --}}
            <div class="mt-6 flex justify-end gap-3">

                <button
                    type="button"
                    x-on:click="close()"
                    class="rounded-2xl border border-gray-300 px-6 py-3 font-semibold transition hover:bg-gray-100">
                    Cancel
                </button>

                <button
                    type="button"
                    x-on:click="save()"
                    x-bind:disabled="busy"
                    class="rounded-2xl bg-[#F5C000] px-6 py-3 font-semibold text-[#4D3900] transition hover:bg-yellow-400 disabled:cursor-not-allowed disabled:opacity-50">

                    <span x-show="!busy">Add money</span>
                    <span x-show="busy" style="display: none;">Saving...</span>

                </button>

            </div>

        </div>

    </div>

</div>