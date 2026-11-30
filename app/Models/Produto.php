<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produto extends Model
{
    protected $table = 'produtos';

    protected $fillable = [
        'pedido_id',
        'produto_id',
        'nome_produto',
        'preco_produto',
        'quantidade_produto',
        'total_produto',
    ];

    protected $casts = [
        'preco_produto' => 'decimal:2',
        'total_produto' => 'decimal:2',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
    public function catalogoProduto(): BelongsTo
    {
        return $this->belongsTo(CatalogoProduto::class, 'produto_id');
    }

}
