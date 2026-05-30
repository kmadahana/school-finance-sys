<?php

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

new
#[Layout('components.layouts.sidebar')]
class extends Component
{
    use WithFileUploads;

    public string $name = '';

    public string $email = '';

    // Temporary uploaded file (preview before save).
    public $photo = null;

    public function mount(): void
    {
        $this->name = auth()->user()->name;
        $this->email = auth()->user()->email;
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo', ['photo' => ['image', 'max:2048']]); // 2 MB
    }

    public function save(): void
    {
        $user = auth()->user();

        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'photo' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($this->photo) {
            // Replace any previous avatar.
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
            $user->avatar_path = $this->photo->store('avatars', 'public');
        }

        // Changing email re-triggers verification.
        if ($user->email !== $data['email']) {
            $user->email_verified_at = null;
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->save();

        $this->reset('photo');
        session()->flash('status', 'Profile updated.');
    }

    public function removePhoto(): void
    {
        $user = auth()->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->update(['avatar_path' => null]);
        }

        $this->reset('photo');
        session()->flash('status', 'Profile photo removed.');
    }
};
