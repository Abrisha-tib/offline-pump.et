<?php

namespace App\Enums;

enum RoleType: string
{
    case SUPER_ADMIN = 'super-admin';
    case ADMIN = 'admin';
    case FINANCE = 'finance';
    case WORKER = 'worker';
    case GOV = 'gov';
    case REGISTRAR = 'registrar';
}
