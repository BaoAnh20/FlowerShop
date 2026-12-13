<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class CloudinaryService
{
    public function uploadImage(UploadedFile $file, string $folder = 'baflorist/products'): string
    {
        $cloudName = (string) config('services.cloudinary.cloud_name');
        $apiKey    = (string) config('services.cloudinary.api_key');
        $apiSecret = (string) config('services.cloudinary.api_secret');

        if ($cloudName === '' || $apiKey === '' || $apiSecret === '') {
            throw new RuntimeException('Thiếu cấu hình CLOUDINARY_CLOUD_NAME, CLOUDINARY_API_KEY hoặc CLOUDINARY_API_SECRET.');
        }

        $timestamp = time();
        $paramsToSign = [
            'folder'    => $folder,
            'timestamp' => $timestamp,
        ];
        ksort($paramsToSign);

        $signatureString = urldecode(http_build_query($paramsToSign)) . $apiSecret;
        $signature = sha1($signatureString);

        $stream = fopen($file->getRealPath(), 'r');
        if ($stream === false) {
            throw new RuntimeException('Không thể đọc file ảnh tải lên.');
        }

        try {
            $response = Http::asMultipart()
                ->timeout(30)
                ->post("https://api.cloudinary.com/v1_1/{$cloudName}/image/upload", [
                    [
                        'name'     => 'file',
                        'contents' => $stream,
                        'filename' => $file->getClientOriginalName(),
                    ],
                    [
                        'name'     => 'api_key',
                        'contents' => $apiKey,
                    ],
                    [
                        'name'     => 'timestamp',
                        'contents' => (string) $timestamp,
                    ],
                    [
                        'name'     => 'signature',
                        'contents' => $signature,
                    ],
                    [
                        'name'     => 'folder',
                        'contents' => $folder,
                    ],
                ]);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $secureUrl = $response->json('secure_url');
        if (!$response->successful() || empty($secureUrl)) {
            throw new RuntimeException('Upload ảnh lên Cloudinary thất bại: ' . $response->body());
        }

        return (string) $secureUrl;
    }
}