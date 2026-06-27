<?php

declare(strict_types=1);

namespace App\Domain\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class DomainException extends Exception
{
    /**
     * Get the HTTP status code for this exception.
     */
    abstract public function getStatusCode(): int;

    /**
     * Get the machine-readable error code for this exception.
     */
    abstract public function getErrorCode(): string;

    /**
     * Render the exception into an HTTP response.
     *
     * Laravel's exception handler automatically calls the render() method
     * on any exception that defines it, enabling self-rendering exceptions.
     */
    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => $this->getMessage(),
            'code'    => $this->getErrorCode(),
        ], $this->getStatusCode());
    }
}
