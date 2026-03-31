<?php

namespace App\Enums;

enum ProjectDetailType: string
{
    case Repo = 'repo';
    case Server = 'server';
    case Login = 'login';
    case Api = 'api';
}
