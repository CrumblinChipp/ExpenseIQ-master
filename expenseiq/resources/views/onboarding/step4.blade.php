<x-onboarding-shell
    :step="4"
    icon="fa-check"
    title="Welcome to ExpenseIQ!"
    subtitle="Your account is ready. Here is what happens next.">

    <div class="mt-12 space-y-4">

        <div class="flex items-center gap-6 bg-[#FFF2AF] border-2 border-yellow-400 rounded-3xl px-8 py-6">

            <div class="w-14 h-14 rounded-full bg-[#8B6400] flex items-center justify-center shrink-0">
                <i class="fa-solid fa-compass text-white text-2xl"></i>
            </div>

            <div>
                <h3 class="text-[30px] font-bold text-[#5B4300]">A quick tour</h3>
                <p class="text-[22px] text-[#6E5B25]">We will show you what each part of the dashboard means.</p>
            </div>

        </div>

        <div class="flex items-center gap-6 bg-[#FFF2AF] border-2 border-yellow-400 rounded-3xl px-8 py-6">

            <div class="w-14 h-14 rounded-full bg-[#8B6400] flex items-center justify-center shrink-0">
                <i class="fa-solid fa-question text-white text-2xl"></i>
            </div>

            <div>
                <h3 class="text-[30px] font-bold text-[#5B4300]">Need it again?</h3>
                <p class="text-[22px] text-[#6E5B25]">Press the ? icon at the top of any page to replay its tour.</p>
            </div>

        </div>

    </div>

    <form action="{{ route('welcome.finish') }}" method="POST" class="mt-12">

        @csrf

        <button
            type="submit"
            class="w-full h-20 rounded-2xl border-2 border-black bg-white text-[#5B4300] text-[34px] font-black transition hover:bg-yellow-100">
            Go to my Dashboard
            <i class="fa-solid fa-arrow-right ml-2"></i>
        </button>

    </form>

</x-onboarding-shell>