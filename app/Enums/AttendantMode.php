<?php

namespace App\Enums;

enum AttendantMode: string
{
    case None = 'none';
    case Ask = 'ask';
    case Code = 'code';
    case Fixed = 'fixed';
}
