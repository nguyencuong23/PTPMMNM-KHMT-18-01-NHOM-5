<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->index(['invoice_date', 'id']);
            $table->dropIndex(['invoice_date']);
        });

        if (DB::getDriverName() === 'sqlite') {
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->index('invoice_id');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('invoice_items', function (Blueprint $table) {
                $table->dropIndex(['invoice_id']);
            });
        }

        Schema::table('invoices', function (Blueprint $table) {
            $table->index('invoice_date');
            $table->dropIndex(['invoice_date', 'id']);
        });
    }
};
