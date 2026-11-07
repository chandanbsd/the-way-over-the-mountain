<?php

namespace App\Livewire\Pages;

use App\Actions\RegisterMember;
use App\Livewire\Concerns\MapsActionErrors;
use App\Livewire\Forms\RegisterForm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Register')]
class Register extends Component
{
    use MapsActionErrors;
    use WithFileUploads;

    public RegisterForm $form;

    public function register(RegisterMember $registerMember): void
    {
        $this->form->email = Str::lower(trim($this->form->email));

        $data = $this->form->validate();

        // Each registration stores a photo and sends an email, so cap them per address.
        $throttleKey = 'register:'.request()->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            throw ValidationException::withMessages([
                'form.email' => 'Too many registrations from your address. Please try again later.',
            ]);
        }
        RateLimiter::hit($throttleKey, 3600);

        try {
            $user = $registerMember->handle(
                Arr::except($data, ['photo', 'password_confirmation']),
                $this->form->photo,
            );
        } catch (ValidationException $exception) {
            $this->rethrowForForm($exception);
        }

        Auth::login($user);
        session()->regenerate();

        $this->redirect('/');
    }

    public function render(): View
    {
        return view('livewire.pages.register');
    }
}
