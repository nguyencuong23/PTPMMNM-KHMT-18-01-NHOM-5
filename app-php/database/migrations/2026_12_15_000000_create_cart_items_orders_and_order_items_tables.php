<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $codeCollation = Schema::getConnection()->getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_bin';

        Schema::create('cart_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->timestamps();

            $table->unique(['user_id', 'product_id']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('code', 'order_code');
            $table->renameColumn('total', 'total_amount');
        });
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'user_id')) {
                $table->foreignId('user_id')->nullable()->constrained('users')->restrictOnDelete();
            }
            $table->dateTime('ordered_at')->nullable()->index();
            $table->timestamp('updated_at')->nullable();
            $table->index(['user_id', 'ordered_at']);
        });
        DB::table('orders')->update(['ordered_at' => DB::raw('created_at')]);

        Schema::table('order_items', function (Blueprint $table) use ($codeCollation) {
            $table->string('stock_code', 32)->nullable()->collation($codeCollation);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['stock_code', 'created_at', 'updated_at']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'ordered_at']);
            $table->dropIndex(['ordered_at']);
            // Keep the buyer association when reverting to legacy order columns.
            $table->dropColumn(['ordered_at', 'updated_at']);
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->renameColumn('order_code', 'code');
            $table->renameColumn('total_amount', 'total');
        });
        Schema::dropIfExists('cart_items');
    }
};
