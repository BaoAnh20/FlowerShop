<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->boolean('payment_review_required')->default(false);
            $table->string('payment_review_reason', 500)->nullable();
            $table->string('payment_resolution', 30)->nullable();
            $table->timestamp('payment_reviewed_at')->nullable();
            $table->foreignId('payment_reviewed_by')->nullable()
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['payment_reviewed_by']);
            $table->dropColumn([
                'payment_review_required',
                'payment_review_reason',
                'payment_resolution',
                'payment_reviewed_at',
                'payment_reviewed_by',
            ]);
        });
    }
};
