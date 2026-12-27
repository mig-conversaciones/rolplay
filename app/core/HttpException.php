<?php

declare(strict_types=1);

namespace App\Core;

/** Error previsto con un código HTTP y un mensaje que sí se puede mostrar. */
final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
