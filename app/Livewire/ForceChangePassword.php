<?php

namespace App\Livewire;

use Livewire\Component;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ForceChangePassword extends Component
{
    public $current_password = '';
    public $new_password = '';
    public $new_password_confirmation = '';
    public $portalPrefix = 'portal-guru';

    public function mount()
    {
        if (request()->is('portal-siswa/*')) {
            $this->portalPrefix = 'portal-siswa';
        } elseif (request()->is('portal-perpustakaan/*')) {
            $this->portalPrefix = 'portal-perpustakaan';
        } else {
            $this->portalPrefix = 'portal-guru';
        }
    }

    public function changePassword()
    {
        $this->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        $user = Auth::user();

        if (!$user) {
            return redirect('/login');
        }

        if (!Hash::check($this->current_password, $user->getAuthPassword())) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini tidak sesuai.',
            ]);
        }

        $user->forceFill([
            'password' => $this->new_password,
            'must_change_password' => false,
        ])->save();

        return redirect()->route($this->portalPrefix . '.dashboard');
    }

    public function render()
    {
        return view('livewire.force-change-password');
    }
}
