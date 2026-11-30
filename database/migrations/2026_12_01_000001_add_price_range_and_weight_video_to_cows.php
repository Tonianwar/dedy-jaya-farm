<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cows', function (Blueprint $table) {
            $table->unsignedBigInteger('price_min')->nullable()->after('price');
            $table->unsignedBigInteger('price_max')->nullable()->after('price_min');
        });

        DB::table('cows')->whereNotNull('price')->update([
            'price_min' => DB::raw('price'),
            'price_max' => DB::raw('price'),
        ]);

        Schema::table('weight_logs', function (Blueprint $table) {
            $table->string('youtube_url')->nullable()->after('photo_path');
        });
    }

    public function down(): void
    {
        Schema::table('weight_logs', function (Blueprint $table) {
            $table->dropColumn('youtube_url');
        });

        Schema::table('cows', function (Blueprint $table) {
            $table->dropColumn(['price_min', 'price_max']);
        });
    }
};
