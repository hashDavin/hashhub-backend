<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    /** Standard app user (team listing, project assignee). */
    case User = 'user';
}
