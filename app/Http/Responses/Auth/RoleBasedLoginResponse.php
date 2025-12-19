<?php

namespace App\Http\Responses\Auth;

use App\Models\User;
use Filament\Http\Responses\Auth\Contracts\LoginResponse as Responsable;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

class RoleBasedLoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse | Redirector
    {
        $user = auth()->user();

        if (!$user instanceof User) {
            return redirect()->to('/login');
        }

        // Route users based on their role
        if ($user->isAdmin()) {
            return redirect()->to('/admin');
        } elseif ($user->isInstructor()) {
            return redirect()->to('/instructor');
        } elseif ($user->isStudent()) {
            return redirect()->to('/student');
        }

        // Fallback to login
        return redirect()->to('/login');
    }
}

