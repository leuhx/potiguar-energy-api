<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usina_municipio', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usina_id')->constrained('usinas')->cascadeOnDelete();
            // Nulo quando o nome do SIGA não casou com nenhum município do IBGE.
            // Consultar municipio_id IS NULL gera o relatório de municípios não casados.
            $table->foreignId('municipio_id')->nullable()->constrained('municipios')->nullOnDelete();
            $table->string('nome_bruto');
            $table->char('uf_bruta', 2)->nullable();
            $table->timestamps();

            $table->unique(['usina_id', 'nome_bruto', 'uf_bruta']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usina_municipio');
    }
};
