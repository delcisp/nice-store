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
        Schema::create('pagamentos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pedido_id')->constrained('pedidos')->cascadeOnDelete();
            $table->string('gateway')->default('juntos_se_faz');
            $table->string('gateway_pagamento_id')->nullable();
            $table->string('referencia')->nullable();
            $table->decimal('valor', 10, 2);
            $table->string('status')->default('pendente');
            $table->text('pix_code')->nullable();
            $table->json('gateway_response')->nullable();

            $table->timestamps();

            $table->index('gateway_pagamento_id');
            $table->index('referencia');
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pagamentos');
    }
};
