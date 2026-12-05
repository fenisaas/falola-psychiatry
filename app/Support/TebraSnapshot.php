<?php

namespace App\Support;

final class TebraSnapshot extends SignedPublicationSnapshot
{
    protected const DIRECTORY = 'tebra';

    protected const SIGNATURE_DOMAIN = 'falola:tebra-publication:v1';

    protected const LABEL = 'Tebra';
}
