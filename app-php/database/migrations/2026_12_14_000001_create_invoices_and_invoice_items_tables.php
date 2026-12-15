<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $codeCollation = Schema::getConnection()->getDriverName() === 'sqlite' ? 'BINARY' : 'utf8mb4_bin';

        Schema::create('invoices', function (Blueprint $table) use ($codeCollation) {
            $table->id();
            $table->string('invoice_no', 32)->collation($codeCollation)->unique();
            $table->dateTime('invoice_date')->index();
            $table->timestamps();
        });

        Schema::create('invoice_items', function (Blueprint $table) use ($codeCollation) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->string('stock_code', 32)->collation($codeCollation)->index();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
        Schema::dropIfExists('invoices');
    }
};
