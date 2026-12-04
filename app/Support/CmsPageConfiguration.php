<?php

namespace App\Support;

interface CmsPageConfiguration
{
    /** @return array<string, array<string, mixed>> */
    public function validate(mixed $content, bool $publishing = false): array;
}
