<?php

declare(strict_types=1);

namespace App\Http\Controllers\Traits;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

trait ApiResponse
{
    /**
     * Build a standardized JSON API response.
     *
     * Shape:
     * {
     *   "message": "Human readable message",
     *   "status_code": 200,
     *   "data": { ... },
     *   "meta": { ... },   // optional, for paginated lists
     *   "links": { ... }   // optional, for paginated lists
     * }
     */
    protected function jsonResponse(int $statusCode, string $message, mixed $data = null): JsonResponse
    {
        $payload = [
            'message'     => $message,
            'status_code' => $statusCode,
        ];

        if ($data !== null) {
            if ($data instanceof AnonymousResourceCollection) {
                // Capture pagination meta and links if it is a resource collection
                $resolved = $data->response()->getData(true);
                $payload['data'] = $resolved['data'] ?? [];
                
                if (isset($resolved['meta'])) {
                    $payload['meta'] = $resolved['meta'];
                }
                if (isset($resolved['links'])) {
                    $payload['links'] = $resolved['links'];
                }
            } elseif ($data instanceof JsonResource) {
                // Resolves single resource array, bypassing Laravel's default 'data' wrapping
                $payload['data'] = $data->resolve();
            } else {
                $payload['data'] = $data;
            }
        }

        return response()->json($payload, $statusCode);
    }

    /**
     * Send a successful JSON response.
     */
    protected function successResponse(mixed $data = null, string $message = 'Success', int $statusCode = 200): JsonResponse
    {
        return $this->jsonResponse($statusCode, $message, $data);
    }

    /**
     * Send an error JSON response.
     */
    protected function errorResponse(string $message, int $statusCode = 400, mixed $errors = null, ?string $errorCode = null): JsonResponse
    {
        $payload = [
            'message'     => $message,
            'status_code' => $statusCode,
        ];

        if ($errorCode !== null) {
            $payload['code'] = $errorCode;
        }

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $statusCode);
    }
}
