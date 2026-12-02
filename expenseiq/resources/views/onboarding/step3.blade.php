@php
    $label = 'block text-[#5B4300] font-bold text-2xl mb-4';
    $field = 'w-full h-20 rounded-2xl border border-gray-300 px-6 text-2xl outline-none focus:ring-2 focus:ring-yellow-500';
@endphp

<x-onboarding-shell
    :step="3"
    icon="fa-receipt"
    title="Log your first expense"
    subtitle="Something small from today is perfect. This is how you will track every peso.">

    <form action="{{ route('welcome.step3.save') }}" method="POST" class="mt-12 space-y-10">

        @csrf

        {{-- What for --}}
        <div>
            <label for="title" class="{{ $label }}">WHAT DID YOU SPEND ON?</label>
            <input
                id="title"
                type="text"
                name="title"
                value="{{ old('title') }}"
                maxlength="255"
                placeholder="e.g. Lunch, Jeepney fare"
                required
                class="{{ $field }}">
        </div>

        <div class="grid grid-cols-1 gap-8 md:grid-cols-2">

            {{-- Category --}}
            <div>
                <label for="category_id" class="{{ $label }}">CATEGORY</label>
                <select id="category_id" name="category_id" required class="{{ $field }} bg-white">
                    <option value="">Choose a category</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>
                            {{ $category->category_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Amount --}}
            <div>
                <label for="amount" class="{{ $label }}">AMOUNT (₱)</label>
                <input
                    id="amount"
                    type="number"
                    name="amount"
                    step="0.01"
                    min="0.01"
                    value="{{ old('amount') }}"
                    placeholder="0.00"
                    required
                    class="{{ $field }}">
            </div>

        </div>

        {{-- Wallet --}}
        <div>
            <label for="wallet_id" class="{{ $label }}">PAY FROM</label>
            <select id="wallet_id" name="wallet_id" class="{{ $field }} bg-white">
                <option value="">No wallet</option>
                @foreach($wallets as $wallet)
                    <option value="{{ $wallet->id }}" @selected((string) old('wallet_id', $loop->first ? $wallet->id : '') === (string) $wallet->id)>
                        {{ $wallet->name }}
                    </option>
                @endforeach
            </select>
            <p class="mt-3 text-lg text-[#B3A477]">The amount is taken out of the wallet you choose.</p>
        </div>

        <button
            type="submit"
            class="w-full h-20 rounded-2xl border-2 border-black bg-white text-[#5B4300] text-[34px] font-black transition hover:bg-yellow-100">
            Save and continue
            <i class="fa-solid fa-arrow-right ml-2"></i>
        </button>

        <div class="flex items-center justify-between text-xl font-semibold text-[#8A6A00]">
            <a href="{{ route('welcome.step2') }}" class="hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back
            </a>
            <a href="{{ route('welcome.step4') }}" class="hover:underline">Skip for now</a>
        </div>

    </form>

</x-onboarding-shell>