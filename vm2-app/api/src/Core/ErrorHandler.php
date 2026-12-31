<?php

declare(strict_types=1);

namespace App\Core;

use ErrorException;
use Throwable;

class ErrorHandler
{
    public static function register(): void
    {
        set_error_handler([self::class, 'handleError']);
        set_exception_handler(function (Throwable $e): void {
            self::toResponse($e)->send();
        });
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new ErrorException($message, 0, $severity, $file, $line);
    }

    public static function toResponse(Throwable $e): Response
    {
        if ($e instanceof HttpException) {
            $error = ['message' => $e->getMessage()];
            if ($e->details() !== []) {
                $error['details'] = $e->details();
            }

            return Response::json(['error' => $error], $e->status());
        }

        error_log(sprintf(
            '%s: %s in %s:%d',
            $e::class,
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ));

        return Response::json(['error' => ['message' => 'Something went wrong on the server.']], 500);
    }
}