<?php

namespace App\Livewire\Pages;

use App\Actions\RegisterMember;
use App\Livewire\Forms\RegisterForm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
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
    use WithFileUploads;

    public RegisterForm $form;

    public function register(RegisterMember $registerMember): void
    {
        $this->form->email = Str::lower(trim($this->form->email));

        $data = $this->form->validate();

        try {
            $user = $registerMember->handle(
                Arr::except($data, ['photo', 'password_confirmation']),
                $this->form->photo,
            );
        } catch (ValidationException $exception) {
            // The action reports errors by field name; show them on the form's fields.
            throw ValidationException::withMessages(
                collect($exception->errors())->mapWithKeys(fn ($messages, $field) => ["form.$field" => $messages])->all()
            );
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
