@php
    $label = 'block text-[#5B4300] font-bold text-2xl mb-4';
    $field = 'w-full h-20 rounded-2xl border border-gray-300 px-6 text-2xl outline-none focus:ring-2 focus:ring-yellow-500';
@endphp

<x-onboarding-shell
    :step="1"
    icon="fa-user"
    title="Let's get to know you"
    subtitle="Tell us a little about yourself. The name you choose is what appears on your dashboard.">

    <form action="{{ route('welcome.step1.save') }}" method="POST" class="mt-12 space-y-10">

        @csrf

        {{-- Nickname --}}
        <div>
            <label for="nickname" class="{{ $label }}">NICKNAME</label>
            <input
                id="nickname"
                type="text"
                name="nickname"
                value="{{ old('nickname', $user->nickname) }}"
                placeholder="e.g. Cole"
                maxlength="20"
                required
                class="{{ $field }}">
        </div>

        {{-- Age --}}
        <div>
            <label for="age" class="{{ $label }}">AGE</label>
            <input
                id="age"
                type="number"
                name="age"
                min="13"
                max="120"
                value="{{ old('age', $user->age) }}"
                placeholder="e.g. 21"
                required
                class="{{ $field }}">
        </div>

        {{-- Occupation --}}
        <div>
            <label for="occupation" class="{{ $label }}">OCCUPATION</label>
            <input
                id="occupation"
                type="text"
                name="occupation"
                list="occupation-list"
                maxlength="60"
                value="{{ old('occupation', $user->occupation) }}"
                placeholder="e.g. Student, Nurse, Freelancer"
                required
                class="{{ $field }}">

            <datalist id="occupation-list">
                @foreach($occupations as $occupation)
                    <option value="{{ $occupation }}"></option>
                @endforeach
            </datalist>
        </div>

        {{-- Where the money comes from --}}
        <div>
            <label class="{{ $label }} mb-1">WHERE DOES YOUR MONEY COME FROM?</label>
            <p class="mb-4 text-lg text-[#B3A477]">Pick all that apply.</p>

            <div class="flex flex-wrap gap-3">

                @foreach($sources as $source)

                    <label class="cursor-pointer">

                        <input
                            type="checkbox"
                            name="income_sources[]"
                            value="{{ $source }}"
                            class="peer sr-only"
                            @checked(in_array($source, old('income_sources', $user->income_sources ?? []), true))>

                        <span class="inline-block rounded-full border-2 border-yellow-400 bg-white px-6 py-3 text-xl font-semibold text-[#5B4300] transition hover:bg-yellow-50 peer-checked:bg-yellow-400 peer-focus-visible:ring-2 peer-focus-visible:ring-yellow-600">
                            {{ $source }}
                        </span>

                    </label>

                @endforeach

            </div>
        </div>

        <button
            type="submit"
            class="w-full h-20 rounded-2xl border-2 border-black bg-white text-[#5B4300] text-[34px] font-black transition hover:bg-yellow-100">
            Continue
            <i class="fa-solid fa-arrow-right ml-2"></i>
        </button>

    </form>

</x-onboarding-shell>