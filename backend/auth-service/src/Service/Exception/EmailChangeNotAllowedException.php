<?php

declare(strict_types=1);

namespace App\Service\Exception;

use RuntimeException;

final class EmailChangeNotAllowedException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The email address cannot be changed here.');
    }
}
