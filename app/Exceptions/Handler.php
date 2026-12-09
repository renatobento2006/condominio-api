<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\Access\AuthorizationException;
use Symfony\Component\HttpFoundation\Response;

class Handler extends ExceptionHandler
{
    /**
     * Register the exception handling callbacks for the application.
     */
    public function register(): void
    {
        $this->renderable(function (ModelNotFoundException $e, $request) {
            return response()->json([
                'status' => 'error',
                'message' => 'Resource not found',
            ], Response::HTTP_NOT_FOUND);
        });

        $this->renderable(function (AuthorizationException $e, $request) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage() ?: 'Forbidden',
            ], Response::HTTP_FORBIDDEN);
        });

        $this->renderable(function (AuthenticationException $e, $request) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage() ?: 'Unauthenticated',
            ], Response::HTTP_UNAUTHORIZED);
        });

        $this->renderable(function (ValidationException $e, $request) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->errors(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        });

        $this->renderable(function (Throwable $e, $request) {
            if (config('app.debug')) {
                return null; // let Laravel show debug page
            }

            return response()->json([
                'status' => 'error',
                'message' => 'An internal error occurred',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        });
    }
}
