<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CatalogoProduto extends Model
{
    protected $table = 'catalogo_produtos';


    protected $fillable = [
        'nome',
        'descricao',
        'preco',
        'categoria',
        'imagem',
        'emoji',
        'bg',
        'rating',
        'label',
        'ativo',
    ];

    protected function casts(): array
    {
        return [
            'preco' => 'decimal:2',
            'rating' => 'decimal:1',
            'ativo' => 'boolean',
        ];
    }

    }
