@props([
    'heading' => '',
    'subheading' => '',
    // 'light' (default) or 'dark' — 'dark' forces a dark form panel by scoping a
    // `.dark` class onto it, which flips every Flux component to its dark styling.
    'theme' => 'light',
])

@php $isDark = $theme === 'dark'; @endphp

{{--
    Split-screen auth shell: full-height image panel on the LEFT, form on the RIGHT.
    On mobile the image panel is hidden and the form stacks to full width.
    The panel is a solid themed colour + overlay placeholder — swap in a licensed
    image later by setting a background-image on `.auth-panel` (do NOT hotlink photos).

    Optional `stepper` slot renders above the heading (used by the OTP flows).
--}}
<div class="flex min-h-screen">
    {{-- Image / brand panel (left; collapses on mobile) --}}
    <div class="auth-panel relative hidden w-1/2 overflow-hidden bg-emerald-700 lg:block">
        <div class="absolute inset-0 bg-gradient-to-tl from-emerald-900/80 via-emerald-800/40 to-transparent"></div>
        <div class="relative flex h-full flex-col justify-end p-12 text-white">
            <flux:heading size="xl" class="max-w-md text-white">
                Stewardship you can account for.
            </flux:heading>
            <flux:text class="mt-3 max-w-md text-emerald-50/90">
                Transparent fee collection, budgets and reporting for every shilling that
                passes through the school.
            </flux:text>
        </div>
    </div>

    {{-- Form side (right). When dark, the `dark` class + dark bg make Flux render its dark variant. --}}
    <div @class([
        'flex w-full flex-col px-6 py-8 sm:px-12 lg:w-1/2 xl:px-20',
        'dark bg-zinc-950 text-zinc-200' => $isDark,
    ])>
        <header>
            <x-brand />
        </header>

        <main class="flex flex-1 items-center justify-center py-12">
            <div class="w-full max-w-sm">
                @isset($stepper)
                    {{ $stepper }}
                @endisset

                @if ($heading)
                    <flux:heading size="xl" class="mb-1">{{ $heading }}</flux:heading>
                @endif
                @if ($subheading)
                    <flux:text class="mb-8">{{ $subheading }}</flux:text>
                @endif

                {{ $slot }}
            </div>
        </main>

        <footer>
            <flux:text size="sm" class="text-zinc-400">
                &copy; {{ now()->year }} {{ config('app.name') }}. All rights reserved.
            </flux:text>
        </footer>
    </div>
</div>
