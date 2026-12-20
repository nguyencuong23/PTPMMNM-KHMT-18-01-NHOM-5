<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('skus', fn (Blueprint $table) => $table->boolean('stock_is_demo')->default(false));
    }

    public function down(): void
    {
        if (DB::table('skus')->where('stock_is_demo', true)->exists()) {
            throw new RuntimeException('Cần đối soát tồn thử trước khi bỏ cờ.');
        }
        Schema::table('skus', fn (Blueprint $table) => $table->dropColumn('stock_is_demo'));
    }
};
