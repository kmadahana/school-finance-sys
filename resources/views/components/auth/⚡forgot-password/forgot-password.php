<?php

use Illuminate\Support\Facades\Password;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;

new
#[Layout('components.layouts.app')]
class extends Component
{
    #[Validate('required|string|email')]
    public string $email = '';

    public function sendResetLink(): void
    {
        $this->validate();

        // Always report the same neutral status so we don't leak which emails exist.
        Password::sendResetLink(['email' => $this->email]);

        session()->flash('status', __('If that account exists, a password reset link is on its way.'));

        $this->reset('email');
    }
};
