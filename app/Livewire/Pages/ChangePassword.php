<?php

namespace App\Livewire\Pages;

use App\Actions\ChangePassword as ChangePasswordAction;
use App\Livewire\Concerns\MapsActionErrors;
use App\Livewire\Forms\PasswordForm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Change password')]
class ChangePassword extends Component
{
    use MapsActionErrors;

    public PasswordForm $form;

    public function save(ChangePasswordAction $changePassword): void
    {
        $data = $this->form->validate();

        try {
            $changePassword->handle(Auth::user(), $data['current_password'], $data['password']);
        } catch (ValidationException $exception) {
            $this->rethrowForForm($exception);
        }

        $this->redirect('/');
    }

    public function render(): View
    {
        return view('livewire.pages.change-password', ['mustChange' => Auth::user()->must_change_password]);
    }
}
