<?php

declare(strict_types=1);

namespace App\Api;

final class ApiVersionHeaderMiddleware
{
    public function __construct(private string $version)
    {
    }

    public function before(): void
    {
        \Flight::response()->header('X-API-Version', $this->version);
    }
}
