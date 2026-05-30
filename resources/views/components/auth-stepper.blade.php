@props([
    'steps' => [],   // ['Email', 'Verify', 'Password']
    'current' => 1,  // 1-based index of the active step
])

{{-- Numbered stepper. Colours use dark: variants so it reads correctly on both the
     light form panel (register) and the dark form panel (password reset). --}}
<ol class="mb-8 flex items-center gap-2">
    @foreach ($steps as $i => $label)
        @php
            $number = $i + 1;
            $isComplete = $number < $current;
            $isCurrent = $number === $current;
        @endphp

        <li class="flex items-center gap-2">
            <span @class([
                'flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold transition',
                'bg-emerald-600 text-white' => $isComplete || $isCurrent,
                'bg-zinc-200 text-zinc-500 dark:bg-zinc-700 dark:text-zinc-400' => ! $isComplete && ! $isCurrent,
            ])>
                @if ($isComplete)
                    <flux:icon.check variant="micro" />
                @else
                    {{ $number }}
                @endif
            </span>

            <span @class([
                'text-sm font-medium whitespace-nowrap',
                'text-zinc-900 dark:text-white' => $isCurrent,
                'text-zinc-500 dark:text-zinc-400' => ! $isCurrent,
            ])>{{ $label }}</span>
        </li>

        @if (! $loop->last)
            <li aria-hidden="true" class="h-px w-6 bg-zinc-200 dark:bg-zinc-700"></li>
        @endif
    @endforeach
</ol>
