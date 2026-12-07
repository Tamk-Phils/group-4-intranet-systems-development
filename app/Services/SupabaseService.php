<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SupabaseService
{
    /**
     * Determine whether Supabase URL and anon key are configured.
     */
    public function isConfigured(): bool
    {
        return filled(config('services.supabase.url'))
            && filled(config('services.supabase.anon_key'));
    }

    /**
     * Return sanitized Supabase connection metadata for diagnostics.
     *
     * @return array{configured: bool, url: ?string, bucket: string, db_driver: string}
     */
    public function metadata(): array
    {
        return [
            'configured' => $this->isConfigured(),
            'url' => config('services.supabase.url'),
            'bucket' => (string) config('services.supabase.bucket', 'teamboard-documents'),
            'db_driver' => (string) config('database.default'),
        ];
    }

    /**
     * Check connectivity against Supabase Auth health endpoint.
     *
     * @return array{configured: bool, reachable: bool, status_code: ?int, message: string}
     */
    public function checkStatus(): array
    {
        if (! $this->isConfigured()) {
            return [
                'configured' => false,
                'reachable' => false,
                'status_code' => null,
                'message' => 'Supabase credentials are not configured in .env.',
            ];
        }

        $url = rtrim((string) config('services.supabase.url'), '/');
        $anonKey = (string) config('services.supabase.anon_key');

        try {
            $response = Http::timeout(3)
                ->withHeaders(['apikey' => $anonKey])
                ->get($url.'/auth/v1/health');

            $reachable = $response->successful() || $response->status() === 401;

            return [
                'configured' => true,
                'reachable' => $reachable,
                'status_code' => $response->status(),
                'message' => $reachable
                    ? 'Supabase project endpoint is reachable.'
                    : 'Supabase returned HTTP '.$response->status().'.',
            ];
        } catch (Throwable $exception) {
            Log::channel('teamboard')->warning('Supabase health check failed', [
                'error' => $exception->getMessage(),
            ]);

            return [
                'configured' => true,
                'reachable' => false,
                'status_code' => null,
                'message' => 'Unable to reach Supabase endpoint.',
            ];
        }
    }

    /**
     * Optionally mirror a file to Supabase Storage when a service role key is set.
     */
    public function mirrorDocument(string $storagePath, string $contents, string $mimeType): bool
    {
        $serviceKey = config('services.supabase.service_role_key');

        if (! $this->isConfigured() || blank($serviceKey)) {
            return false;
        }

        $url = rtrim((string) config('services.supabase.url'), '/');
        $bucket = (string) config('services.supabase.bucket', 'teamboard-documents');

        try {
            $response = Http::timeout(10)
                ->withToken((string) $serviceKey)
                ->withHeaders([
                    'apikey' => (string) $serviceKey,
                    'x-upsert' => 'true',
                ])
                ->withBody($contents, $mimeType)
                ->post("{$url}/storage/v1/object/{$bucket}/{$storagePath}");

            return $response->successful();
        } catch (Throwable $exception) {
            Log::channel('teamboard')->warning('Supabase storage mirror failed', [
                'path' => $storagePath,
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
