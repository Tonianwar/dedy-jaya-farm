<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cow_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cow_id')->constrained()->cascadeOnDelete();
            $table->string('buyer_name', 150);
            $table->text('buyer_address');
            $table->string('buyer_whatsapp', 30);
            $table->unsignedBigInteger('down_payment');
            $table->timestamp('booked_at');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('converted_to_sale_at')->nullable();
            $table->timestamps();

            $table->index(['cow_id', 'cancelled_at', 'converted_to_sale_at']);
        });

        Schema::create('cow_sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cow_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('buyer_name', 150);
            $table->text('buyer_address');
            $table->string('buyer_whatsapp', 30);
            $table->unsignedBigInteger('sale_amount');
            $table->timestamp('sold_at');
            $table->timestamps();
        });

        Schema::create('cow_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cow_id')->constrained()->cascadeOnDelete();
            $table->string('photo_path');
            $table->string('caption', 150)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['cow_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cow_photos');
        Schema::dropIfExists('cow_sales');
        Schema::dropIfExists('cow_bookings');
    }
};
