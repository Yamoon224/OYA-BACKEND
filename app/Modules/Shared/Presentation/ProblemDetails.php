<?php

declare(strict_types=1);

namespace App\Modules\Shared\Presentation;

use App\Modules\Shared\Domain\DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders every API error as application/problem+json (RFC 9457).
 */
final class ProblemDetails
{
    public static function render(Throwable $error, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        [$status, $code, $extra, $headers] = match (true) {
            $error instanceof DomainException => [$error->status, $error->errorCode, [], []],
            $error instanceof ValidationException => [422, 'validation_failed', ['errors' => $error->errors()], []],
            $error instanceof AuthenticationException => [401, 'unauthenticated', [], []],
            $error instanceof HttpExceptionInterface => [
                $error->getStatusCode(),
                match ($error->getStatusCode()) {
                    403 => 'forbidden',
                    404 => 'not_found',
                    405 => 'method_not_allowed',
                    419 => 'csrf_token_mismatch',
                    429 => 'too_many_requests',
                    default => 'http_error',
                },
                [],
                $error->getHeaders(),
            ],
            default => [500, 'server_error', [], []],
        };

        return new JsonResponse([
            'type' => 'about:blank',
            'title' => trans("errors.{$code}"),
            'status' => $status,
            'code' => $code,
            ...$extra,
        ], $status, ['Content-Type' => 'application/problem+json', ...$headers]);
    }
}
