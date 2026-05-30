<x-auth-split heading="Welcome back" subheading="Log in to your {{ config('app.name') }} account.">
    {{-- Status flashed after a successful password reset, etc. --}}
    @if (session('status'))
        <flux:callout variant="success" class="mb-6" icon="check-circle">
            {{ session('status') }}
        </flux:callout>
    @endif

    <form wire:submit="login" class="flex flex-col gap-6">
        <flux:input
            wire:model="email"
            label="Email address"
            type="email"
            placeholder="you@example.com"
            autocomplete="email"
            required
            autofocus
        />

        <flux:field>
            <div class="flex items-center justify-between">
                <flux:label>Password</flux:label>
                <flux:link href="{{ route('password.otp') }}" wire:navigate variant="subtle" class="text-sm">
                    Forgot password?
                </flux:link>
            </div>
            <flux:input
                wire:model="password"
                type="password"
                placeholder="Your password"
                autocomplete="current-password"
                viewable
                required
            />
            <flux:error name="password" />
        </flux:field>

        <flux:checkbox wire:model="remember" label="Remember me" />

        <flux:button type="submit" variant="primary" class="w-full">
            <span wire:loading.remove wire:target="login">Log in</span>
            <span wire:loading wire:target="login">Logging in…</span>
        </flux:button>
    </form>

    <flux:text class="mt-6 text-center text-sm text-zinc-500 dark:text-zinc-400">
        Accounts are issued by your school administrator.
    </flux:text>

    {{--
        Make the browser's Back button return to the landing page from login.
        We push a duplicate history entry on load; the first Back press pops it and
        fires popstate, which we intercept to send the user home — regardless of how
        they arrived here. `@script` re-runs after wire:navigate visits too.
    --}}
    @script
    <script>
        history.pushState(null, '', location.href);
        window.addEventListener('popstate', () => window.location.replace(@js(route('home'))), { once: true });
    </script>
    @endscript
</x-auth-split>
