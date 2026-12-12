<?php

namespace App\Enums;

enum EmailDeliveryStatus: string
{
    case Pending = 'Pending';
    case Sent = 'Sent';
    case Failed = 'Failed';
}
