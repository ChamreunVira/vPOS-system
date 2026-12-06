<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Laravel') }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans text-neutral-900 antialiased">
    <main class="flex min-h-screen items-center justify-center bg-neutral-100 p-4 sm:p-6">
        <div
            class="grid w-full max-w-5xl overflow-hidden rounded-2xl bg-white shadow-xl ring-1 ring-neutral-200 lg:grid-cols-2">

            {{-- Left column: illustration (hidden on small screens) --}}
            <section
                class="hidden flex-col items-center justify-center gap-8 bg-neutral-950 p-12 text-center text-white lg:flex">
                <x-auth-illustration class="w-full max-w-sm" />

                <div class="max-w-xs space-y-2">
                    <h2 class="text-xl font-semibold tracking-tight">
                        {{ __('Secure access to your store') }}
                    </h2>
                    <p class="text-sm leading-relaxed text-neutral-400">
                        {{ __('Sign in to manage sales, stock and reports from one place.') }}
                    </p>
                </div>
            </section>

            {{-- Right column: branding + form --}}
            <section class="flex flex-col justify-center px-6 py-10 sm:px-12 sm:py-14">
                <div class="mx-auto w-full max-w-sm">
                    <a href="/" class="inline-flex items-center gap-3">
                        <x-application-logo class="size-10 object-contain" />
                        <span class="text-xl font-semibold tracking-tight text-neutral-950">
                            {{ config('app.name', 'vPOS') }}
                        </span>
                    </a>

                    <div class="mt-10">
                        {{ $slot }}
                    </div>
                </div>
            </section>

        </div>
    </main>
</body>

</html>
