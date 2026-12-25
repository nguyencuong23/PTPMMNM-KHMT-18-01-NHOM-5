<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->string('image_url', 2048)->nullable();
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->after('name')
                ->constrained('categories')
                ->nullOnDelete();
        });

        if (Schema::hasColumn('products', 'category')) {
            $names = DB::table('products')
                ->whereNotNull('category')
                ->select('category')
                ->distinct()
                ->pluck('category');

            $now = now();
            $usedSlugs = [];
            $nameToId = [];

            foreach ($names as $rawName) {
                $name = mb_substr(trim((string) $rawName), 0, 100);
                if ($name === '' || isset($nameToId[$name])) {
                    continue;
                }

                $base = Str::slug($name) ?: 'danh-muc';
                $slug = mb_substr($base, 0, 110);
                $suffix = 2;
                while (isset($usedSlugs[$slug])) {
                    $slug = mb_substr($base, 0, 110 - strlen((string) $suffix) - 1).'-'.$suffix;
                    $suffix++;
                }
                $usedSlugs[$slug] = true;

                $id = DB::table('categories')->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'image_url' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                $nameToId[$name] = $id;
            }

            foreach ($nameToId as $name => $categoryId) {
                DB::table('products')
                    ->where('category', $name)
                    ->update(['category_id' => $categoryId]);
            }

            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('products', 'category')) {
            Schema::table('products', function (Blueprint $table) {
                $table->string('category', 100)->nullable()->after('name');
            });
        }

        if (Schema::hasColumn('products', 'category_id') && Schema::hasTable('categories')) {
            $categories = DB::table('categories')->pluck('name', 'id');
            foreach ($categories as $id => $name) {
                DB::table('products')
                    ->where('category_id', $id)
                    ->update(['category' => $name]);
            }
        }

        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
        });

        Schema::dropIfExists('categories');
    }
};
