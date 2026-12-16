<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen mv-gradient-bg antialiased dark:bg-linear-to-b dark:from-neutral-950 dark:to-neutral-900">
        <div class="bg-background flex min-h-svh flex-col items-center justify-center gap-6 p-6 md:p-10">
            <div class="flex w-full max-w-sm flex-col gap-2">
                <a href="{{ route('home') }}" class="flex flex-col items-center text-center" wire:navigate>
                    <img src="{{ asset('images/michigan-virtual-logo.png') }}" alt="Michigan Virtual" class="w-48 h-auto" />
                    <h1 class="text-2xl font-bold leading-tight text-[#115e6e]">
                        Professional Learning Services Page Builder
                    </h1>
                    <p class="mt-1 text-base text-[#6d6e71]">by Michigan Virtual</p>
                </a>
                <hr class="mx-auto my-4 w-16 border-t-2 border-[#b5cd34]" />
                <div class="flex flex-col gap-6">
                    {{ $slot }}
                </div>
            </div>
        </div>
        @fluxScripts
    </body>
</html>
