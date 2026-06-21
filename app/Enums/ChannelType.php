<?php

namespace App\Enums;

enum ChannelType: string
{
    case TELEBIRR = 'telebirr';
    case USSD = 'ussd';
    case SMS = 'sms';
    case CASH = 'cash';
}
