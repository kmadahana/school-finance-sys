<x-app-shell>
    <flux:heading size="xl">Settings</flux:heading>
    <flux:text class="mt-1">Manage your password and appearance.</flux:text>

    @if (session('status'))
        <flux:callout variant="success" class="mt-6" icon="check-circle">{{ session('status') }}</flux:callout>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        {{-- Appearance (client-side; Flux persists it to localStorage and toggles .dark) --}}
        <flux:card>
            <flux:heading size="lg">Appearance</flux:heading>
            <flux:text class="mt-1">Choose how the app looks.</flux:text>

            <flux:radio.group x-data variant="segmented" x-model="$flux.appearance" class="mt-4">
                <flux:radio value="light" icon="sun">Light</flux:radio>
                <flux:radio value="dark" icon="moon">Dark</flux:radio>
                <flux:radio value="system" icon="computer-desktop">System</flux:radio>
            </flux:radio.group>
        </flux:card>

        {{-- Password --}}
        <flux:card>
            <flux:heading size="lg">Update password</flux:heading>
            <form wire:submit="updatePassword" class="mt-4 flex flex-col gap-6">
                <flux:input wire:model="current_password" type="password" label="Current password" viewable required />
                <flux:input wire:model="password" type="password" label="New password" viewable required />
                <flux:input wire:model="password_confirmation" type="password" label="Confirm new password" viewable required />
                <div class="flex justify-end">
                    <flux:button type="submit" variant="primary">Update password</flux:button>
                </div>
            </form>
        </flux:card>
    </div>
</x-app-shell>
