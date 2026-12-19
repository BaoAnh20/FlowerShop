<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('CREATE EXTENSION IF NOT EXISTS vector;');

            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'embedding')) {
                    $table->addColumn('vector', 'embedding', ['dimensions' => 768])->nullable();
                }
            });

            DB::statement('
                CREATE INDEX IF NOT EXISTS products_embedding_hnsw_idx
                ON products
                USING hnsw (embedding vector_cosine_ops);
            ');
        } else {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'embedding')) {
                    $table->text('embedding')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('DROP INDEX IF EXISTS products_embedding_hnsw_idx;');
        }

        Schema::table('products', function (Blueprint $table) {
            if (Schema::hasColumn('products', 'embedding')) {
                $table->dropColumn('embedding');
            }
        });
    }
};