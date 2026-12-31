<?php

namespace App\Filament\Pages\Auth;

use App\Models\User;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class Login extends BaseLogin
{
    /**
     * Si los datos son correctos pero la cuenta espera aprobación, se dice así.
     */
    protected function throwFailureValidationException(): never
    {
        $user = User::where('email', $this->data['email'] ?? '')->first();

        if (
            $user
            && ! $user->estaAprobado()
            && Hash::check($this->data['password'] ?? '', $user->password)
        ) {
            throw ValidationException::withMessages([
                'data.email' => 'Tu cuenta todavía espera la aprobación de un administrador.',
            ]);
        }

        parent::throwFailureValidationException();
    }
}
