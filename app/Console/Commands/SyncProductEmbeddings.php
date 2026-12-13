<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\GeminiEmbeddingService;
use Illuminate\Console\Command;

class SyncProductEmbeddings extends Command
{
    protected $signature = 'products:sync-embeddings {--all : Ghi đè cả sản phẩm đã có embedding}';

    protected $description = 'Sinh vector embedding (768 chiều) và lưu vào cột products.embedding';

    public function handle(GeminiEmbeddingService $embeddingService): int
    {
        $apiKey = (string) (config('services.gemini.api_key') ?? env('GEMINI_API_KEY') ?? '');
        if ($apiKey === '') {
            $this->error('Thiếu GEMINI_API_KEY.');
            return self::FAILURE;
        }

        $query = Product::query()->with('category:id,name')->orderBy('id');
        if (!$this->option('all')) {
            $query->whereNull('embedding');
        }

        $products = $query->get();
        if ($products->isEmpty()) {
            $this->info('Không có sản phẩm nào cần cập nhật embedding.');
            return self::SUCCESS;
        }

        $ok = 0;
        $fail = 0;

        foreach ($products as $product) {
            try {
                $embeddingService->syncProduct($product, $apiKey);
                $ok++;
            } catch (\Throwable $e) {
                $fail++;
                $this->warn("Product #{$product->id} lỗi: " . $e->getMessage());
            }
        }

        $this->info("Hoàn tất: {$ok} thành công, {$fail} lỗi.");
        return self::SUCCESS;
    }
}