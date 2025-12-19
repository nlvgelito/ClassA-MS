<?php

namespace App\Filament\Pages;

use App\Http\Responses\Auth\RoleBasedLoginResponse;
use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login;

class UnifiedLogin extends Login
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (\DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();
            return null;
        }

        $data = $this->form->getState();

        // Use default auth guard (not Filament::auth() since we're not in a panel context)
        if (!auth()->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->throwFailureValidationException();
        }

        $user = auth()->user();

        session()->regenerate();

        return app(RoleBasedLoginResponse::class);
    }

    public function mount(): void
    {
        // If already logged in, redirect to appropriate panel
        if (auth()->check()) {
            $user = auth()->user();
            
            if ($user->isAdmin()) {
                redirect()->to('/admin');
                return;
            } elseif ($user->isInstructor()) {
                redirect()->to('/instructor');
                return;
            } elseif ($user->isStudent()) {
                redirect()->to('/student');
                return;
            }
        }

        $this->form->fill();
    }
}

