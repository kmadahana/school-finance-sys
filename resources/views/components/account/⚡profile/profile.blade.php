<x-app-shell>
    <flux:heading size="xl">Profile</flux:heading>
    <flux:text class="mt-1">Update your name, email and profile picture.</flux:text>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <flux:card class="mt-8 max-w-xl">
        <form wire:submit="save" class="flex flex-col gap-6">
            {{-- Avatar --}}
            @php($current = auth()->user()->avatar_url)
            <div class="flex flex-col items-center gap-4 sm:flex-row">
                <flux:avatar
                    size="xl"
                    :src="$photo ? $photo->temporaryUrl() : $current"
                    :initials="$photo || $current ? null : collect(explode(' ', auth()->user()->name))->take(2)->map(fn ($p) => mb_substr($p, 0, 1))->implode('')"
                    color="emerald"
                />
                <div class="flex flex-col gap-2">
                    <flux:input type="file" wire:model="photo" label="Profile picture" accept="image/*" class="max-w-xs" />
                    <flux:error name="photo" />
                    <div class="flex items-center gap-3">
                        <flux:text size="sm">JP, PNG or GIF, up to 2&nbsp;MB.</flux:text>
                        @if ($current)
                            <flux:link href="#" wire:click.prevent="removePhoto" variant="subtle" class="text-sm">Remove</flux:link>
                        @endif
                        <span wire:loading wire:target="photo"><flux:text size="sm">Uploading…</flux:text></span>
                    </div>
                </div>
            </div>

            <flux:separator />

            <flux:input wire:model="name" label="Full name" required />
            <flux:input wire:model="email" label="Email address" type="email" required />
            @if (! auth()->user()->hasVerifiedEmail())
                <flux:text size="sm" class="text-amber-600 dark:text-amber-400">Your email is not verified.</flux:text>
            @endif

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">
                    <span wire:loading.remove wire:target="save">Save changes</span>
                    <span wire:loading wire:target="save">Saving…</span>
                </flux:button>
            </div>
        </form>
    </flux:card>
</x-app-shell>
