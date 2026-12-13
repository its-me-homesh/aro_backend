<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Exceptions\HttpResponseException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle Unauthenticated errors
        $exceptions->render(function (AuthenticationException $e, $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'status' => Response::HTTP_UNAUTHORIZED,
                    'title' => 'Unauthorized',
                    'message' => 'Unauthenticated.',
                ], Response::HTTP_UNAUTHORIZED);
            }

            return redirect()->guest(route('login'));
        });

        // Handle Validation errors
        $exceptions->render(function (ValidationException $e, $request) {
            $errors = $e->errors();
            $flatCount = count($errors, COUNT_RECURSIVE) - count($errors);
            $firstMessage = $e->validator->errors()->first();

            return response()->json([
                'status' => Response::HTTP_UNPROCESSABLE_ENTITY,
                'title' => 'Validation Error',
                'message' => "{$firstMessage} (Total {$flatCount} validation error" . ($flatCount > 1 ? 's' : '') . ")",
                'errors' => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        });

        $exceptions->render(function (InvalidSignatureException $e, $request) {
            // Log::warning('Invalid signature detected', [
            //     'full_url' => $request->fullUrl(),
            //     'expected_host' => config('app.url'),
            //     'client_ip' => $request->ip(),
            //     'user_agent' => $request->userAgent(),
            // ]);
    
            return response()->json([
                'status' => Response::HTTP_FORBIDDEN,
                'title' => 'Forbidden',
                'message' => 'The verification link is invalid or has expired. Please request a new one.',
                'error' => 'InvalidSignature',
            ], Response::HTTP_FORBIDDEN);
        });

        $exceptions->render(function (HttpException $e, $request) {
            if ($e->getStatusCode() === 403) {
                return response()->json([
                    'status' => Response::HTTP_FORBIDDEN,
                    'title' => 'Forbidden',
                    'message' => $e->getMessage() ?? "You don't have permission to access this resource.",
                    'error' => 'Forbidden',
                ], Response::HTTP_FORBIDDEN);
            }

            return response()->json([
                'status' => $e->getStatusCode(),
                'title' => 'Error',
                'message' => $e->getMessage() ?? 'An error occurred.',
                'error' => class_basename($e),
                ], $e->getStatusCode());
        });
    })
    ->create();

