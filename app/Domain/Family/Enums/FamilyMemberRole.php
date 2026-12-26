<?php

namespace App\Domain\Family\Enums;

enum FamilyMemberRole: string
{
    case Parent = 'parent';
    case Child = 'child';
}
