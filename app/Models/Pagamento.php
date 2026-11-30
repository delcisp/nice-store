<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pagamento extends Model
{
    protected $table = 'pagamentos';

    protected $fillable = [
        'pedido_id',
        'gateway',
        'gateway_pagamento_id',
        'referencia',
        'valor',
        'status',
        'pix_code',
        'gateway_response',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'gateway_response' => 'array',
    ];

    public function pedido(): BelongsTo
    {
        return $this->belongsTo(Pedido::class, 'pedido_id');
    }
}
