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
        Schema::create('pedidos', function (Blueprint $table) {
            $table->order_id();
            $table->string("currency");
            $table->string("amount");
            $table->string("reference");
            $table->string("method");
            $table->string("type");
            $table->string("status");
            $table->boolean('simulated')->nullable()->default(false);
            $table->string("pix_code");
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};
