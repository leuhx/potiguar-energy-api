<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('importacoes', function (Blueprint $table) {
            $table->id();
            $table->string('fonte', 30)->default('siga');
            // Vem de DatGeracaoConjuntoDados (ex.: 2026-12-06).
            $table->date('data_geracao_dataset')->nullable();
            $table->timestamp('iniciada_em')->nullable();
            $table->timestamp('finalizada_em')->nullable();
            // em_andamento | concluida | falhou
            $table->string('status', 20)->default('em_andamento');
            $table->unsignedInteger('total_lido')->default(0);
            $table->unsignedInteger('total_criado')->default(0);
            $table->unsignedInteger('total_atualizado')->default(0);
            $table->unsignedInteger('total_ignorado')->default(0);
            $table->text('erro')->nullable();
            $table->timestamps();

            $table->index(['fonte', 'data_geracao_dataset']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('importacoes');
    }
};
