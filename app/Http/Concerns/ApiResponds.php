<?php

namespace App\Http\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\AbstractPaginator;
use Symfony\Component\HttpFoundation\Response;

trait ApiResponds
{
    /**
     * Return a standardized success response.
     *
     * @param  array<string, mixed>  $meta
     */
    protected function success(
        mixed $data = null,
        string $message = '',
        int $status = Response::HTTP_OK,
        array $meta = [],
    ): JsonResponse {
        $payload = ['success' => true];

        if ($message !== '') {
            $payload['message'] = $message;
        }

        if ($data instanceof AbstractPaginator) {
            $items = $data->items();
            $payload['data'] = $items;
            $payload['meta'] = array_merge([
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
            ], $meta);
        } elseif ($data instanceof ResourceCollection) {
            $resolved = $data->resolve();
            $payload['data'] = $resolved;
            if (! empty($meta)) {
                $payload['meta'] = $meta;
            }
        } elseif ($data instanceof JsonResource) {
            $payload['data'] = $data;
        } elseif ($data !== null) {
            $payload['data'] = $data;
            if (! empty($meta)) {
                $payload['meta'] = $meta;
            }
        }

        return response()->json($payload, $status);
    }

    /**
     * Return a standardized error response.
     *
     * @param  array<string, mixed>  $errors
     */
    protected function error(
        string $message,
        int $status = Response::HTTP_BAD_REQUEST,
        array $errors = [],
        string $code = '',
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if (! empty($errors)) {
            $payload['errors'] = $errors;
        }

        if ($code !== '') {
            $payload['code'] = $code;
        }

        return response()->json($payload, $status);
    }

    protected function notFound(string $message = 'Not found.'): JsonResponse
    {
        return $this->error($message, Response::HTTP_NOT_FOUND);
    }

    protected function forbidden(string $message = 'Forbidden.'): JsonResponse
    {
        return $this->error($message, Response::HTTP_FORBIDDEN);
    }

    protected function unauthorized(string $message = 'Unauthenticated.'): JsonResponse
    {
        return $this->error($message, Response::HTTP_UNAUTHORIZED);
    }

    protected function validationFailed(string $message = 'Validation failed.', array $errors = []): JsonResponse
    {
        return $this->error($message, Response::HTTP_UNPROCESSABLE_ENTITY, $errors);
    }
}
