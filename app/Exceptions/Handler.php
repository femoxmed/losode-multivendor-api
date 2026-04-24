<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class Handler extends ExceptionHandler
{
    public function register(): void
    {
        $this->renderable(function (ValidationException $exception, $request): JsonResponse {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $exception->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        });

        $this->renderable(function (AuthenticationException $exception, $request): JsonResponse {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], Response::HTTP_UNAUTHORIZED);
        });

        $this->renderable(function (ModelNotFoundException $exception, $request): JsonResponse {
            return response()->json([
                'success' => false,
                'message' => 'Resource not found.',
            ], Response::HTTP_NOT_FOUND);
        });

        $this->renderable(function (HttpExceptionInterface $exception, $request): JsonResponse {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage() ?: Response::$statusTexts[$exception->getStatusCode()],
            ], $exception->getStatusCode());
        });

        $this->renderable(function (Throwable $exception, $request): ?JsonResponse {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => config('app.debug')
                    ? $exception->getMessage()
                    : 'An unexpected error occurred.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        });
    }
}
