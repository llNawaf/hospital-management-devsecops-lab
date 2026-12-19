<?php

namespace App\Http\Livewire\Admins;

use App\Models\employee;
use Livewire\Component;
use Livewire\WithPagination;

// Nurses are employees with the "nurse" position; records are managed on the Employees page.
class Nurses extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public function render()
    {
        return view('livewire.admins.nurses', [
            'nurses' => employee::where('position', 'nurse')->latest()->paginate(10),
        ])->layout('admins.layouts.app');
    }
}
