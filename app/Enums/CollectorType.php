<?php

namespace App\Enums;

enum CollectorType: string
{
    case Kiosk = 'kiosk';
    case Link = 'link';
    case Widget = 'widget';
}
