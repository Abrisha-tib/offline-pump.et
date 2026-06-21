<?php

namespace App\Enums;

enum BillStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case OVERDUE = 'overdue';
    case CANCELLED = 'cancelled';
    case VOIDED = 'voided';
}
