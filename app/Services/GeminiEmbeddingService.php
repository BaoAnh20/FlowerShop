<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiEmbeddingService
{
    public const DIMENSIONS = 768;

    public function resolveModel(): string
    {
        $model = trim((string) (config('services.gemini.embedding_model') ?? env('GEMINI_EMBEDDING_MODEL') ?? 'gemini-embedding-001'));

        if ($model === '' || $model === 'text-embedding-004') {
            return 'gemini-embedding-001';
        }

        return $model;
    }

    /**
     * Trả về mảng 768 số thực cho đoạn văn bản đầu vào.
     *
     * @return float[]
     */
    public function embedText(string $text, ?string $apiKey = null): array
    {
        $key = trim((string) ($apiKey ?? config('services.gemini.api_key') ?? env('GEMINI_API_KEY') ?? ''));
        if ($key === '') {
            throw new RuntimeException('Thiếu GEMINI_API_KEY.');
        }

        $cleanText = trim($text);
        if ($cleanText === '') {
            throw new RuntimeException('Nội dung đầu vào để tạo embedding đang rỗng.');
        }

        $model = $this->resolveModel();
        $modelPath = str_starts_with($model, 'models/') ? $model : "models/{$model}";
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/{$modelPath}:embedContent";

        $response = Http::timeout(30)
            ->withQueryParameters(['key' => $key])
            ->post($endpoint, [
                'model' => $modelPath,
                'content' => [
                    'parts' => [
                        ['text' => $cleanText],
                    ],
                ],
                'outputDimensionality' => self::DIMENSIONS,
            ]);

        if (!$response->successful()) {
            throw new RuntimeException("Gemini API lỗi HTTP {$response->status()}: {$response->body()}");
        }

        $values = $response->json('embedding.values');
        if (!is_array($values) || empty($values)) {
            throw new RuntimeException('Không nhận được mảng embedding.values từ Gemini API.');
        }

        $dims = count($values);
        if ($dims !== self::DIMENSIONS) {
            throw new RuntimeException("Nhận {$dims} chiều, nhưng hệ thống yêu cầu " . self::DIMENSIONS . ' chiều.');
        }

        return array_map('floatval', $values);
    }

    /**
     * Chuyển mảng vector sang chuỗi literal cho PostgreSQL ::vector.
     *
     * @param float[] $values
     */
    public function toVectorLiteral(array $values): string
    {
        return '[' . implode(',', array_map('floatval', $values)) . ']';
    }

    /**
     * Ghép thông tin sản phẩm thành chuỗi mô tả chuẩn để tạo embedding.
     */
    public function buildProductDocument(Product $product): string
    {
        $product->loadMissing('category:id,name');

        return implode(' | ', array_filter([
            $product->name,
            $product->category?->name,
            $product->style,
            $product->primary_flower,
            $product->occasion,
            $product->details,
        ]));
    }

    /**
     * Sinh và lưu embedding (768 chiều) trực tiếp cho một sản phẩm vào cột products.embedding.
     */
    public function syncProduct(Product $product, ?string $apiKey = null): void
    {
        $docText = $this->buildProductDocument($product);
        $values = $this->embedText($docText, $apiKey);
        $literal = $this->toVectorLiteral($values);

        DB::statement('UPDATE products SET embedding = ?::vector WHERE id = ?', [$literal, $product->id]);
    }
}