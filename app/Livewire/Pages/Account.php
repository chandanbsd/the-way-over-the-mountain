<?php

namespace App\Livewire\Pages;

use App\Actions\UpdateProfile;
use App\Livewire\Concerns\MapsActionErrors;
use App\Livewire\Forms\ProfileForm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
#[Title('Your profile')]
class Account extends Component
{
    use MapsActionErrors;
    use WithFileUploads;

    public ProfileForm $form;

    public function mount(): void
    {
        $user = Auth::user();

        Gate::authorize('updateProfile', $user);

        $this->form->setUser($user);
    }

    public function save(UpdateProfile $updateProfile): void
    {
        $user = Auth::user();
        $data = $this->form->validate();

        try {
            $updateProfile->handle($user, $user, Arr::only($data, ['first_name', 'last_name', 'age']), $this->form->photo);
        } catch (ValidationException $exception) {
            $this->rethrowForForm($exception);
        }

        $this->form->photo = null;
        $this->dispatch('toast', message: 'Profile saved', tone: 'success');
    }

    public function render(): View
    {
        return view('livewire.pages.account', ['user' => Auth::user()->refresh()]);
    }
}
