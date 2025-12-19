<?php

namespace App\Filament\Resources\LoginResource\Pages;

use App\Filament\Resources\LoginResource;
use Filament\Resources\Pages\Page;

class Login extends Page
{
    protected static string $resource = LoginResource::class;

    protected static string $view = 'filament.resources.login-resource.pages.login';
}
