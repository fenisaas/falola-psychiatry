<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;

class AdministratorPasswordReset extends ResetPassword
{
    protected function resetUrl(mixed $notifiable): string
    {
        return rtrim(config('app.url'), '/').route('admin.password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false);
    }
}
