<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();

            // Pemilik barang
            $table->foreignId('user_id')->constrained()->onDelete('cascade');

            // Informasi barang
            $table->string('title');
            $table->text('description');

            $table->enum('category', [
                'art',
                'craft',
                'textile',
                'jewelry',
                'antique',
                'instrument',
                'ceremony',
                'other'
            ]);

            $table->string('condition')->default('Good');
            $table->decimal('weight', 10, 2)->nullable();
            $table->string('dimensions')->nullable();

            // Lokasi
            $table->string('origin')->nullable(); // Contoh: Ubud, Gianyar
            $table->text('pickup_address')->nullable();

            // Lelang
            $table->decimal('starting_price', 15, 2);
            $table->decimal('bid_increment', 15, 2);
            $table->decimal('current_highest_bid', 15, 2);
            $table->decimal('buy_now_price', 15, 2)->nullable();

            $table->dateTime('start_at');
            $table->dateTime('end_at');

            $table->enum('status', [
                'scheduled',
                'active',
                'ended'
            ])->default('scheduled');

            // Pemenang
            $table->foreignId('winner_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};