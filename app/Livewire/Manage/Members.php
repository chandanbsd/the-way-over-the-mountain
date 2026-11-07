<?php

namespace App\Livewire\Manage;

use App\Actions\ChangeMemberRole;
use App\Enums\MemberStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.manage')]
#[Title('Members')]
class Members extends Component
{
    public function changeRole(int $id, string $role, ChangeMemberRole $changeMemberRole): void
    {
        $newRole = Role::tryFrom($role);

        abort_if($newRole === null, 422);

        $changeMemberRole->handle(Auth::user(), User::findOrFail($id), $newRole);

        $this->dispatch('toast', message: 'Role updated', tone: 'success');
    }

    public function render(): View
    {
        return view('livewire.manage.members', [
            'members' => User::query()->where('status', MemberStatus::Approved)->orderBy('first_name')->orderBy('last_name')->get(),
            'roles' => Role::cases(),
        ]);
    }
}
