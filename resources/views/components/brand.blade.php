@props([
    'href' => null,
    // 'auto' adapts to dark mode; pass 'light'/'dark' to force one (e.g. on the dark image panel).
    'variant' => 'auto',
])

@php
    // The mark colours flip for the dark image panel where the brand sits on a dark background.
    $textClass = match ($variant) {
        'light' => 'text-white',
        'dark' => 'text-zinc-900',
        default => 'text-zinc-900 dark:text-white',
    };
@endphp

<a href="{{ $href ?? route('home') }}" wire:navigate class="inline-flex items-center gap-2 {{ $textClass }}">
    {{-- Simple graduation-cap mark so we don't depend on an image asset yet. --}}
    <span class="flex size-8 items-center justify-center rounded-lg bg-emerald-600 text-white">
        <flux:icon.academic-cap variant="micro" />
    </span>
    <span class="text-base font-semibold tracking-tight">{{ config('app.name') }}</span>
</a>
