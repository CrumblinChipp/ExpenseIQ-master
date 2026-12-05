@props([
    'step',
    'title',
    'subtitle' => null,
    'icon'     => 'fa-user',
    'total'    => 4,
])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome | ExpenseIQ</title>

    @vite(['resources/css/app.css','resources/js/app.js'])
    <x-theme-style />
    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>

<body class="bg-[#FFF8E8] flex items-center justify-center min-h-screen py-10">

    <div class="w-full max-w-4xl px-4">

        <div class="bg-white border-4 border-yellow-400 rounded-[45px] px-20 py-16">

            <div class="flex justify-center">
                <div class="w-24 h-24 rounded-[28px] bg-yellow-400 flex items-center justify-center">
                    <i class="fa-solid {{ $icon }} text-[#6A5200] text-5xl"></i>
                </div>
            </div>

            <p class="mt-8 text-center text-pink-600 font-bold text-2xl uppercase">
                Step {{ $step }} of {{ $total }}
            </p>

            <div class="mt-4 flex justify-center gap-2" aria-hidden="true">
                @for($i = 1; $i <= $total; $i++)
                    <span class="h-2.5 w-14 rounded-full {{ $i <= $step ? 'bg-yellow-400' : 'bg-gray-200' }}"></span>
                @endfor
            </div>

            <h1 class="mt-6 text-center text-[52px] font-black text-[#5B4300] leading-tight">
                {{ $title }}
            </h1>

            @if($subtitle)
                <p class="mt-5 text-center text-[24px] text-[#B3A477] leading-relaxed max-w-3xl mx-auto">
                    {{ $subtitle }}
                </p>
            @endif

            @if ($errors->any())
                <div class="mt-10 rounded-xl bg-red-50 border border-red-300 p-4">
                    @foreach($errors->all() as $error)
                        <p class="text-red-600">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            {{ $slot }}

        </div>

    </div>

</body>
</html>