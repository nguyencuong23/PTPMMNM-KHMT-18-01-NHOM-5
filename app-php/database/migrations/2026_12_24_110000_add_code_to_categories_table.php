<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('code', 32)->nullable()->after('id');
        });

        $ids = DB::table('categories')->orderBy('id')->pluck('id');
        $n = 1;
        foreach ($ids as $id) {
            DB::table('categories')->where('id', $id)->update([
                'code' => sprintf('DM%02d', $n),
            ]);
            $n++;
        }

        Schema::table('categories', function (Blueprint $table) {
            $table->string('code', 32)->nullable(false)->unique()->change();
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn('code');
        });
    }
};
