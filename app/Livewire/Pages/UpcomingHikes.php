<?php

namespace App\Livewire\Pages;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.app')]
#[Title('Upcoming hikes')]
class UpcomingHikes extends Component
{
    public function render(): View
    {
        return view('livewire.pages.upcoming-hikes');
    }
}
