<?php

namespace App\Support;

final class AdminResetDelivery
{
    public function available(): bool
    {
        $mailer = config('mail.default');
        $configuration = config("mail.mailers.{$mailer}", []);
        $siteUrl = config('app.url');

        return config('admin.password_reset_enabled') === true
            && in_array($configuration['transport'] ?? null, ['smtp', 'sendmail', 'ses', 'ses-v2', 'postmark', 'resend', 'mailgun'], true)
            && filter_var($siteUrl, FILTER_VALIDATE_URL) !== false
            && (! app()->isProduction() || parse_url($siteUrl, PHP_URL_SCHEME) === 'https')
            && filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL) !== false;
    }
}
