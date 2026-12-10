<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-base-200 font-sans antialiased">
        <header class="apcn-topbar">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-3 px-4 py-3">
                <x-app-logo class="h-8 w-auto shrink-0 sm:h-9" />
                <div class="flex min-w-0 items-center gap-3">
                    <span class="eyebrow hidden truncate text-white/70 sm:inline">{{ __('Sponsorship Portal') }}</span>
                    <x-language-switcher class="text-white" />
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-4xl p-4 md:p-8">
            {{ $slot }}
        </main>

        <footer class="mx-auto max-w-4xl px-4 pb-10 text-center text-xs text-base-content/40">
            &copy; {{ date('Y') }} APCN 2027 — J4U Sponsorship
        </footer>
    </body>
</html>
