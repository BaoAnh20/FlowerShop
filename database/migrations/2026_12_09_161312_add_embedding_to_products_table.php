<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Bật extension pgvector
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');

        // 2. Thêm cột embedding kích thước 768 chiều cho bảng products
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'embedding')) {
                $table->addColumn('vector', 'embedding', ['dimensions' => 768])->nullable();
            }
        });

        // 3. Tạo index HNSW dùng cosine distance (vector_cosine_ops)
        DB::statement('
            CREATE INDEX IF NOT EXISTS products_embedding_hnsw_idx
            ON products
            USING hnsw (embedding vector_cosine_ops);
        ');
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS products_embedding_hnsw_idx;');

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'embedding')) {
                $table->dropColumn('embedding');
            }
        });
    }
};