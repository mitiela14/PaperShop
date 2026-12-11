<?php

declare(strict_types=1);

namespace App\Support;

class RequestUrl
{
    public static function baseUrl(): string
    {
        $request = \Flight::request();
        $scheme = !empty($request->scheme) ? $request->scheme : 'http';
        $host = $request->host ?? ($_SERVER['HTTP_HOST'] ?? 'localhost:8000');
        $base = rtrim((string) (\Flight::get('flight.base_url') ?? ''), '/');
        if ($base === '/') {
            $base = '';
        }

        return $scheme . '://' . $host . $base;
    }
}
