<?php

namespace App\Module\LeaseHandover\Enum;

enum ReturnTimeMode: string
{
    case ANYTIME = 'anytime';
    case BETWEEN = 'between';
    case BEFORE = 'before';
    case AFTER = 'after';
    case AT = 'at';
}
