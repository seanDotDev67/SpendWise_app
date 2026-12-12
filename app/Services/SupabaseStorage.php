<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimal authenticated Supabase Storage client for profile photos.
 */
class SupabaseStorage
{
    public static function configured(): bool
    {
        return config('services.supabase.url') && config('services.supabase.service_key');
    }

    public function upload(string $path, string $contents, string $mime): void
    {
        $response = Http::withToken(config('services.supabase.service_key'))
            ->withHeaders(['apikey' => config('services.supabase.service_key'), 'x-upsert' => 'true'])
            ->withBody($contents, $mime)
            ->post($this->objectUrl('object', $path));

        if ($response->failed()) {
            throw new RuntimeException('Supabase upload failed: '.$response->status().' '.$response->body());
        }
    }

    public function delete(string $path): bool
    {
        $response = Http::withToken(config('services.supabase.service_key'))
            ->withHeaders(['apikey' => config('services.supabase.service_key')])
            ->delete($this->objectUrl('object', $path));

        return $response->successful() || $response->notFound();
    }

    public function download(string $path): string
    {
        $response = Http::withToken(config('services.supabase.service_key'))
            ->withHeaders(['apikey' => config('services.supabase.service_key')])
            ->get($this->objectUrl('object', $path));

        if ($response->failed() || $response->body() === '') {
            throw new RuntimeException('Supabase profile photo download failed: '.$response->status());
        }

        return $response->body();
    }

    private function objectUrl(string $prefix, string $path): string
    {
        return config('services.supabase.url').'/storage/v1/'.$prefix.'/'.config('services.supabase.bucket').'/'.$path;
    }
}
