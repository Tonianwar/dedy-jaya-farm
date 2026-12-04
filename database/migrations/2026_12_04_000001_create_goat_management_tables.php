<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('goats', function (Blueprint $table) {
            $table->id();
            $table->string('tag_number')->unique();
            $table->string('slug')->unique();
            $table->string('name')->nullable();
            $table->string('breed');
            $table->string('gender', 20);
            $table->date('birth_date')->nullable();
            $table->date('arrived_at');
            $table->unsignedBigInteger('price')->nullable();
            $table->unsignedBigInteger('price_min')->nullable();
            $table->unsignedBigInteger('price_max')->nullable();
            $table->decimal('initial_weight_kg', 8, 2)->nullable();
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status', 20)->default('available');
            $table->timestamp('sold_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'arrived_at']);
        });

        Schema::create('goat_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goat_id')->constrained()->cascadeOnDelete();
            $table->string('photo_path');
            $table->string('caption', 150)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['goat_id', 'sort_order']);
        });

        Schema::create('goat_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goat_id')->constrained()->cascadeOnDelete();
            $table->string('buyer_name', 150);
            $table->text('buyer_address');
            $table->string('buyer_whatsapp', 30);
            $table->unsignedBigInteger('down_payment');
            $table->timestamp('booked_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('converted_to_sale_at')->nullable();
            $table->timestamps();

            $table->index(['goat_id', 'cancelled_at', 'converted_to_sale_at']);
        });

        Schema::create('goat_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goat_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('buyer_name', 150);
            $table->text('buyer_address');
            $table->string('buyer_whatsapp', 30);
            $table->unsignedBigInteger('sale_amount');
            $table->timestamp('sold_at');
            $table->timestamps();
        });

        Schema::create('goat_weight_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goat_id')->constrained()->cascadeOnDelete();
            $table->date('weighed_at');
            $table->decimal('weight_kg', 8, 2);
            $table->text('note')->nullable();
            $table->string('youtube_url')->nullable();
            $table->timestamps();

            $table->index(['goat_id', 'weighed_at']);
        });

        Schema::create('goat_health_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goat_id')->constrained()->cascadeOnDelete();
            $table->date('recorded_at');
            $table->string('category', 30);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('youtube_url')->nullable();
            $table->timestamps();

            $table->index(['goat_id', 'recorded_at']);
        });

        Schema::create('goat_tags', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('token', 40)->unique();
            $table->foreignId('goat_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('goat_tag_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('goat_tag_id')->constrained()->cascadeOnDelete();
            $table->foreignId('goat_id')->constrained()->cascadeOnDelete();
            $table->timestamp('assigned_at');
            $table->timestamp('released_at')->nullable();
            $table->timestamps();

            $table->index(['goat_tag_id', 'released_at']);
            $table->index(['goat_id', 'released_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('goat_tag_assignments');
        Schema::dropIfExists('goat_tags');
        Schema::dropIfExists('goat_health_records');
        Schema::dropIfExists('goat_weight_logs');
        Schema::dropIfExists('goat_sales');
        Schema::dropIfExists('goat_bookings');
        Schema::dropIfExists('goat_photos');
        Schema::dropIfExists('goats');
    }
};
