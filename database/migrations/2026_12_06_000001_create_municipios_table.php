<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->char('codigo_ibge', 7)->unique();
            $table->string('nome');
            // Nome sem acento, minúsculo e sem pontuação, para casar com o texto do SIGA.
            // Gerado por SigaParser::normalizar() nos dois lados (IBGE e SIGA).
            $table->string('nome_normalizado');
            $table->char('uf', 2);
            $table->timestamps();

            $table->index(['uf', 'nome_normalizado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('municipios');
    }
};
