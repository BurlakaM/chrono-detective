<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

interface ExceptionStatusMap
{
    public function statusFor(\Throwable $error): ?int;
}
