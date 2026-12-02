@php
    $label = 'block text-[#5B4300] font-bold text-2xl mb-4';
    $field = 'w-full h-20 rounded-2xl border border-gray-300 px-6 text-2xl outline-none focus:ring-2 focus:ring-yellow-500';
@endphp

<x-onboarding-shell
    :step="2"
    icon="fa-wallet"
    title="Add your first wallet"
    subtitle="A wallet is anywhere you keep money: cash, a bank account, GCash... Your expenses will be taken out of it.">

    <form action="{{ route('welcome.step2.save') }}" method="POST" class="mt-12 space-y-10">

        @csrf

        {{-- Name --}}
        <div>
            <label for="name" class="{{ $label }}">WALLET NAME</label>
            <input
                id="name"
                type="text"
                name="name"
                value="{{ old('name') }}"
                maxlength="40"
                placeholder="e.g. Cash, BDO, GCash"
                required
                class="{{ $field }}">
        </div>

        {{-- Type --}}
        <div>
            <label class="{{ $label }}">TYPE</label>

            <div class="flex flex-wrap gap-3">

                @foreach($types as $key => $info)

                    <label class="cursor-pointer">

                        <input
                            type="radio"
                            name="type"
                            value="{{ $key }}"
                            class="peer sr-only"
                            @checked(old('type', 'cash') === $key)>

                        <span class="inline-flex items-center gap-2 rounded-full border-2 border-yellow-400 bg-white px-6 py-3 text-xl font-semibold text-[#5B4300] transition hover:bg-yellow-50 peer-checked:bg-yellow-400 peer-focus-visible:ring-2 peer-focus-visible:ring-yellow-600">
                            <i class="fa-solid {{ $info['icon'] }}"></i>
                            {{ $info['label'] }}
                        </span>

                    </label>

                @endforeach

            </div>
        </div>

        {{-- Balance --}}
        <div>
            <label for="balance" class="{{ $label }}">HOW MUCH IS IN IT NOW? (₱)</label>
            <input
                id="balance"
                type="number"
                name="balance"
                step="0.01"
                min="0"
                value="{{ old('balance') }}"
                placeholder="0.00"
                required
                class="{{ $field }}">
        </div>

        <button
            type="submit"
            class="w-full h-20 rounded-2xl border-2 border-black bg-white text-[#5B4300] text-[34px] font-black transition hover:bg-yellow-100">
            Continue
            <i class="fa-solid fa-arrow-right ml-2"></i>
        </button>

        <div class="flex items-center justify-between text-xl font-semibold text-[#8A6A00]">
            <a href="{{ route('welcome.step1') }}" class="hover:underline">
                <i class="fa-solid fa-arrow-left mr-1"></i> Back
            </a>
            <a href="{{ route('welcome.step3') }}" class="hover:underline">Skip for now</a>
        </div>

    </form>

</x-onboarding-shell>