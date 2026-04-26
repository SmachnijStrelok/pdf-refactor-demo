<?php

namespace App\Module\LeaseHandover\Enum;

enum UsageRuleAnswer: string
{
    case YES = 'yes';
    case NO = 'no';
    case ASK_FIRST = 'ask_first';
}
