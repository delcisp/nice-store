<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

Schema::create('catalogo_produtos', function (Blueprint $table) {
    $table->id();
    $table->string('nome');
    $table->text('descricao')->nullable();
    $table->decimal('preco', 10, 2);
    $table->string('categoria')->nullable();
    $table->string('imagem')->nullable();
    $table->string('emoji', 10)->nullable();
    $table->string('bg', 20)->nullable();
    $table->decimal('rating', 2, 1)->nullable();
    $table->string('label')->nullable();
    $table->boolean('ativo')->default(true);
    $table->timestamps();
});

    }

    public function down(): void
    {
        Schema::dropIfExists('catalogo_produtos');
    }
};

