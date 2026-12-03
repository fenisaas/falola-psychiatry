<?php

namespace App\Support;

enum AdminRole: string
{
    case Owner = 'owner';
    case Editor = 'editor';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
