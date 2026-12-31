<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $codeCollation = Schema::getConnection()->getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_bin';

        if (! Schema::hasTable('vouchers')) {
            Schema::create('vouchers', function (Blueprint $table) use ($codeCollation) {
                $table->id();
                $table->string('code', 50)->collation($codeCollation)->unique();
                $table->string('name', 120);
                $table->string('description', 255)->nullable();
                $table->string('type', 20);
                $table->decimal('value', 12, 2)->nullable();
                $table->decimal('max_discount', 12, 2)->nullable();
                $table->decimal('min_order_amount', 12, 2)->default(0);
                $table->unsignedInteger('usage_limit')->nullable();
                $table->unsignedInteger('per_user_limit')->nullable()->default(1);
                $table->unsignedInteger('used_count')->default(0);
                $table->dateTime('starts_at')->nullable()->index();
                $table->dateTime('expires_at')->nullable()->index();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('voucher_usages')) {
            Schema::create('voucher_usages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_id')->constrained('vouchers')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete()->unique();
                $table->decimal('discount_amount', 12, 2);
                $table->dateTime('released_at')->nullable();
                $table->timestamps();

                $table->index(['voucher_id', 'user_id', 'released_at'], 'voucher_usages_lookup_idx');
            });
        }

        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'voucher_id')) {
                $table->foreignId('voucher_id')->nullable()->constrained('vouchers')->nullOnDelete();
            }
            if (! Schema::hasColumn('orders', 'voucher_code')) {
                $table->string('voucher_code', 50)->nullable();
            }
            if (! Schema::hasColumn('orders', 'discount_amount')) {
                $table->decimal('discount_amount', 12, 2)->default(0);
            }
        });
    }

    public function down(): void
    {
        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (Schema::hasColumn('orders', 'voucher_id')) {
                    $table->dropConstrainedForeignId('voucher_id');
                }
                if (Schema::hasColumn('orders', 'voucher_code')) {
                    $table->dropColumn('voucher_code');
                }
                if (Schema::hasColumn('orders', 'discount_amount')) {
                    $table->dropColumn('discount_amount');
                }
            });
        }

        Schema::dropIfExists('voucher_usages');
        Schema::dropIfExists('vouchers');
    }
};
