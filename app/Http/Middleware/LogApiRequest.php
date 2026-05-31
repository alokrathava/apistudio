<?php

namespace App\Http\Middleware;

use App\Models\ApiRequestLog;
use App\Services\PayloadRedactor;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class LogApiRequest
{
    private const MAX_RESPONSE_BYTES = 65536; // 64 KB

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = hrtime(true);

        $response = $next($request);

        try {
            $this->writeLog($request, $response, $startTime);
        } catch (Throwable $e) {
            Log::warning('ApiRequestLog: failed to write log entry.', ['error' => $e->getMessage()]);
        }

        return $response;
    }

    private function writeLog(Request $request, Response $response, int $startTime): void
    {
        $durationMs = (int) round((hrtime(true) - $startTime) / 1_000_000);

        $studioApp = $request->attributes->get('studio_app');
        $user = $request->user();

        ApiRequestLog::create([
            'studio_app_id' => $studioApp?->id,
            'user_id' => $user?->id,
            'method' => strtoupper($request->method()),
            'path' => '/'.ltrim($request->path(), '/'),
            'route_name' => $request->route()?->getName(),
            'status_code' => $response->getStatusCode(),
            'duration_ms' => $durationMs,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_payload' => $this->extractRequestPayload($request),
            'response_payload' => $this->extractResponsePayload($response),
            'error_message' => $this->extractErrorMessage($response),
            'created_at' => now(),
        ]);
    }

    /** @return array<string, mixed>|null */
    private function extractRequestPayload(Request $request): ?array
    {
        if ($request->files->count() > 0) {
            return ['has_files' => true];
        }

        $data = $request->all();

        if (empty($data)) {
            return null;
        }

        return PayloadRedactor::redact($data);
    }

    /** @return array<string, mixed>|null */
    private function extractResponsePayload(Response $response): ?array
    {
        $contentType = $response->headers->get('Content-Type', '');

        if (! str_contains($contentType, 'application/json')) {
            return null;
        }

        $content = $response->getContent();

        if ($content === false || $content === '') {
            return null;
        }

        if (strlen($content) > self::MAX_RESPONSE_BYTES) {
            return ['truncated' => true, 'reason' => 'response_too_large'];
        }

        $decoded = json_decode($content, associative: true);

        if (! is_array($decoded)) {
            return null;
        }

        return PayloadRedactor::redact($decoded);
    }

    private function extractErrorMessage(Response $response): ?string
    {
        $status = $response->getStatusCode();

        if ($status < 400) {
            return null;
        }

        $contentType = $response->headers->get('Content-Type', '');

        if (! str_contains($contentType, 'application/json')) {
            return null;
        }

        $content = $response->getContent();

        if ($content === false || $content === '') {
            return null;
        }

        $decoded = json_decode($content, associative: true);

        if (! is_array($decoded)) {
            return null;
        }

        $message = $decoded['message'] ?? null;

        if (! is_string($message)) {
            return null;
        }

        return substr($message, 0, 1000);
    }
}
