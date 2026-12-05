<?php

namespace App\Support;

final class ContactPhoneSnapshot extends SignedPublicationSnapshot
{
    protected const DIRECTORY = 'contact-phone';

    protected const SIGNATURE_DOMAIN = 'falola:contact-phone-publication:v1';

    protected const LABEL = 'contact telephone';

    protected function validConfirmedPayload(array $data): bool
    {
        $phone = $data['content'];

        return count($data) === 3 && count($phone) === 2
            && ContactInformationConfiguration::validPhone($phone['number'] ?? null, $phone['label'] ?? null);
    }
}
