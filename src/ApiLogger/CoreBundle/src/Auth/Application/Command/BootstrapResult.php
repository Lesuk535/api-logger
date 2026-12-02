<?php

declare(strict_types=1);

namespace ApiLogger\Core\Auth\Application\Command;

enum BootstrapResult
{
    case Created;
    case UsersAlreadyExist;
}
