<div class="rounded-[28px] border-2 border-[#F3C400] bg-white p-6">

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

</div>