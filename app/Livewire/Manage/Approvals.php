<?php

namespace App\Livewire\Manage;

use App\Actions\ApproveMember;
use App\Actions\RejectMember;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.manage')]
#[Title('Approvals')]
class Approvals extends Component
{
    public function approve(int $id, ApproveMember $approveMember): void
    {
        $approveMember->handle(Auth::user(), User::findOrFail($id));

        $this->dispatch('toast', message: 'Member approved', tone: 'success');
    }

    public function reject(int $id, RejectMember $rejectMember): void
    {
        $rejectMember->handle(Auth::user(), User::findOrFail($id));

        $this->dispatch('toast', message: 'Registration rejected', tone: 'notice');
    }

    public function render(): View
    {
        return view('livewire.manage.approvals', [
            'applicants' => User::query()->awaitingReview()->oldest()->get(),
        ]);
    }
}
