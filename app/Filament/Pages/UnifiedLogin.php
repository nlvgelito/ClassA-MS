<?php

namespace App\Filament\Pages;

use App\Http\Responses\Auth\RoleBasedLoginResponse;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Http\Responses\Auth\Contracts\LoginResponse;
use Filament\Pages\Auth\Login;

class UnifiedLogin extends Login
{
    public function authenticate(): ?LoginResponse
    {
        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();
            return null;
        }

        $data = $this->form->getState();

        if (!auth()->attempt($this->getCredentialsFromFormData($data), $data['remember'] ?? false)) {
            $this->throwFailureValidationException();
        }

        session()->regenerate();

        return app(RoleBasedLoginResponse::class);
    }

    public function mount(): void
    {
        if (auth()->check()) {
            $user = auth()->user();
            
            match (true) {
                $user->isAdmin() => redirect()->to('/admin'),
                $user->isInstructor() => redirect()->to('/instructor'),
                $user->isStudent() => redirect()->to('/student'),
                default => null,
            };
            
            return;
        }

        $this->form->fill();
    }
}

