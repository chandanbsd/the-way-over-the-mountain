<?php

namespace App\Livewire\Pages;

use App\Models\GroupSetting;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('About')]
class About extends Component
{
    public function render(): View
    {
        return view('livewire.pages.about', [
            'group' => GroupSetting::current(),
            'staff' => User::query()->publicStaff()->get(),
            // The member list is for approved members only; strangers never even query it.
            'members' => Gate::allows('viewAny', User::class) ? User::query()->memberList()->get() : null,
        ]);
    }
}
