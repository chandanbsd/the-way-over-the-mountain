<?php

namespace App\Livewire\Manage;

use App\Actions\UpdateGroupSettings;
use App\Livewire\Forms\GroupForm;
use App\Models\GroupSetting;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.manage')]
#[Title('Group settings')]
class Group extends Component
{
    public GroupForm $form;

    public function mount(): void
    {
        $this->form->load(GroupSetting::current());
    }

    public function save(UpdateGroupSettings $updateGroupSettings): void
    {
        $data = $this->form->validate();

        $updateGroupSettings->handle(Auth::user(), [...$data, 'description' => $data['description'] ?: null]);

        $this->dispatch('toast', message: 'Group settings saved', tone: 'success');
    }

    public function render(): View
    {
        return view('livewire.manage.group', ['timezones' => timezone_identifiers_list()]);
    }
}
