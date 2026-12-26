<?php

namespace App\Domain\Identity\Enums;

enum PlatformRole: string
{
    case User = 'user';
    case Admin = 'admin';
}
