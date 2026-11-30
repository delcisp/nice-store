<?php

namespace App\Http\Controllers;

use App\Models\CatalogoProduto;

class CatalogoProdutoController extends Controller
{
    public function index()
    {
        return view('welcome', ['produtos' => $this->produtos()]);
    }

    public function checkout()
    {
        return view('checkout', ['produtos' => $this->produtos()]);
    }

    private function produtos()
    {
        return CatalogoProduto::where('ativo', true)
            ->orderBy('id')
            ->get()
            ->map(function ($produto) {
                return [
                    'id'     => $produto->id,
                    'name'   => $produto->nome,
                    'cat'    => $produto->categoria,
                    'price'  => (float) $produto->preco,
                    'emoji'  => $produto->emoji,
                    'bg'     => $produto->bg,
                    'rating' => (float) $produto->rating,
                    'label'  => $produto->label,
                ];
            });
    }
}
