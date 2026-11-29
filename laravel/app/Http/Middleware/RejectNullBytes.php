<?php

namespace App\Http\Middleware;

use App\Services\MessageService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refuses any input carrying a null byte.
 *
 * No field of the application accepts one, and PHP 8 date functions throw a
 * ValueError on it: the date_format rule handed "2026-11-01\0" to
 * DateTime::createFromFormat and the request ended in HTTP 500.
 */
class RejectNullBytes
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->containsNullByte($request->input())) {
            return MessageService::error('A requisição contém um caractere inválido.', 400);
        }

        return $next($request);
    }

    private function containsNullByte(array $values): bool
    {
        foreach ($values as $key => $value) {
            if (str_contains((string) $key, "\0")) {
                return true;
            }

            if (is_array($value) ? $this->containsNullByte($value) : is_string($value) && str_contains($value, "\0")) {
                return true;
            }
        }

        return false;
    }
}
