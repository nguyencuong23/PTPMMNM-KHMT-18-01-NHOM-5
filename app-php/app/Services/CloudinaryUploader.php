<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Throwable;

class CloudinaryUploader
{
    public function upload(UploadedFile $file, ?string $subFolder = null): string
    {
        $cfg = config('services.cloudinary', []);
        foreach (['cloud_name', 'api_key', 'api_secret'] as $field) {
            if (! is_string($cfg[$field] ?? null) || trim($cfg[$field]) === '') {
                throw ValidationException::withMessages([
                    'image' => 'Chưa cấu hình Cloudinary trong tệp .env.',
                ]);
            }
        }

        $cloudName = trim($cfg['cloud_name']);
        $apiKey = trim($cfg['api_key']);
        $apiSecret = trim($cfg['api_secret']);
        $baseFolder = trim((string) ($cfg['folder'] ?? ''), " \t\n\r\0\x0B/");
        $sub = trim((string) $subFolder, " \t\n\r\0\x0B/");
        $folder = trim($baseFolder.($sub !== '' ? '/'.$sub : ''), '/');
        $timestamp = time();

        $signParams = array_filter([
            'folder' => $folder,
            'timestamp' => (string) $timestamp,
        ], fn (string $v): bool => $v !== '');
        ksort($signParams);
        $signature = sha1(
            collect($signParams)->map(fn (string $v, string $k): string => "{$k}={$v}")->implode('&').$apiSecret
        );

        try {
            $payload = [
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ];
            if ($folder !== '') {
                $payload['folder'] = $folder;
            }

            $stream = fopen($file->getRealPath(), 'r');
            try {
                $response = Http::timeout(20)
                    ->attach('file', $stream, $file->getClientOriginalName())
                    ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", $payload);
            } finally {
                if (is_resource($stream)) {
                    fclose($stream);
                }
            }
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'image' => 'Không thể tải ảnh lên Cloudinary. Kiểm tra cấu hình và thử lại.',
            ]);
        }

        $secureUrl = $response->json('secure_url');
        if (! $response->successful() || ! is_string($secureUrl) || $secureUrl === '') {
            throw ValidationException::withMessages([
                'image' => 'Không thể tải ảnh lên Cloudinary. Kiểm tra cấu hình và thử lại.',
            ]);
        }

        return $secureUrl;
    }

    public function isCloudinaryUrl(?string $url): bool
    {
        $cloudName = config('services.cloudinary.cloud_name');
        if (! is_string($url) || $url === '' || ! is_string($cloudName) || trim($cloudName) === '') {
            return false;
        }

        return str_starts_with($url, 'https://res.cloudinary.com/'.trim($cloudName).'/image/upload/');
    }

    public function uploadFromUrl(string $sourceUrl, ?string $subFolder = null): string
    {
        $cfg = config('services.cloudinary', []);
        foreach (['cloud_name', 'api_key', 'api_secret'] as $field) {
            if (! is_string($cfg[$field] ?? null) || trim($cfg[$field]) === '') {
                throw ValidationException::withMessages([
                    'image' => 'Chưa cấu hình Cloudinary trong tệp .env.',
                ]);
            }
        }

        $cloudName = trim($cfg['cloud_name']);
        $apiKey = trim($cfg['api_key']);
        $apiSecret = trim($cfg['api_secret']);
        $baseFolder = trim((string) ($cfg['folder'] ?? ''), " \t\n\r\0\x0B/");
        $sub = trim((string) $subFolder, " \t\n\r\0\x0B/");
        $folder = trim($baseFolder.($sub !== '' ? '/'.$sub : ''), '/');
        $timestamp = time();

        $signParams = array_filter([
            'folder' => $folder,
            'timestamp' => (string) $timestamp,
        ], fn (string $v): bool => $v !== '');
        ksort($signParams);
        $signature = sha1(
            collect($signParams)->map(fn (string $v, string $k): string => "{$k}={$v}")->implode('&').$apiSecret
        );

        try {
            $payload = [
                'file' => $sourceUrl,
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ];
            if ($folder !== '') {
                $payload['folder'] = $folder;
            }

            $response = Http::timeout(25)
                ->asForm()
                ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", $payload);
        } catch (Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'image' => 'Không thể tải ảnh lên Cloudinary. Kiểm tra cấu hình và thử lại.',
            ]);
        }

        $secureUrl = $response->json('secure_url');
        if (! $response->successful() || ! is_string($secureUrl) || $secureUrl === '') {
            throw ValidationException::withMessages([
                'image' => 'Không thể tải ảnh lên Cloudinary. Kiểm tra cấu hình và thử lại.',
            ]);
        }

        return $secureUrl;
    }

    public function destroyByUrl(?string $url): void
    {
        if (! is_string($url) || $url === '') {
            return;
        }

        $cfg = config('services.cloudinary', []);
        foreach (['cloud_name', 'api_key', 'api_secret'] as $field) {
            if (! is_string($cfg[$field] ?? null) || trim($cfg[$field]) === '') {
                return;
            }
        }

        $cloudName = trim($cfg['cloud_name']);
        $prefix = "https://res.cloudinary.com/{$cloudName}/image/upload/";
        if (! str_starts_with($url, $prefix)) {
            return;
        }

        $rest = strtok(substr($url, strlen($prefix)), '?#');
        $rest = preg_replace('#^v\d+/#', '', (string) $rest);
        $publicId = preg_replace('/\.[^.\/]+$/', '', (string) $rest);
        if (! is_string($publicId) || $publicId === '') {
            return;
        }

        $timestamp = time();
        $apiKey = trim($cfg['api_key']);
        $apiSecret = trim($cfg['api_secret']);
        $signature = sha1("public_id={$publicId}&timestamp={$timestamp}{$apiSecret}");

        try {
            Http::timeout(10)->asForm()->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy", [
                'public_id' => $publicId,
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
