<?php

declare(strict_types=1);

namespace App\Enums;

/** Глобальная роль из токена auth-service. Не путать со SUPERADMIN/STORE_ADMIN каталога — это роли внутри store_users. */
enum UserRole: string
{
    case Customer = 'CUSTOMER';
    case Analyst = 'ANALYST';
    case Admin = 'ADMIN';
}
