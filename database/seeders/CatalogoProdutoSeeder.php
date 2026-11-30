<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\CatalogoProduto;

class CatalogoProdutoSeeder extends Seeder
{
    public function run(): void
    {
        $produtos = [
            [
                'id' => 1,
                'nome' => 'Acerola',
                'categoria' => 'Frutas',
                'preco' => 12.90,
                'emoji' => '🍒',
                'bg' => '#fde8e8',
                'rating' => 4.9,
                'label' => 'Mais vendido',
            ],
            [
                'id' => 2,
                'nome' => 'Goiaba',
                'categoria' => 'Frutas',
                'preco' => 9.50,
                'emoji' => '🍐',
                'bg' => '#fdeaf0',
                'rating' => 4.8,
                'label' => null,
            ],
            [
                'id' => 3,
                'nome' => 'Abacaxi',
                'categoria' => 'Frutas',
                'preco' => 7.90,
                'emoji' => '🍍',
                'bg' => '#fdf6dc',
                'rating' => 4.7,
                'label' => null,
            ],
            [
                'id' => 4,
                'nome' => 'Laranja',
                'categoria' => 'Frutas',
                'preco' => 6.50,
                'emoji' => '🍊',
                'bg' => '#fff0e0',
                'rating' => 4.9,
                'label' => 'Novo',
            ],
        ];

        foreach ($produtos as $produto) {
            CatalogoProduto::updateOrCreate(
                ['id' => $produto['id']],
                $produto
            );
        }
    }
}
