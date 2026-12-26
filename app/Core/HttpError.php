<?php
declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class HttpError extends RuntimeException
{
    public function __construct(int $status, string $pesan)
    {
        parent::__construct($pesan, $status);
    }
}
