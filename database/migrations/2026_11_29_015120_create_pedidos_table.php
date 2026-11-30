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
            $table->id();
            $table->string("nome_cliente");
            $table->string("email_cliente");
            $table->decimal("subtotal", 10, 2);
            $table->decimal("envio", 10, 2)->default(0);
            $table->decimal("total", 10, 2);
            $table->string("status")->default("pendente");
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
