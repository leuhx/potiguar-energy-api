<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Fase 2: histórico. O importador grava uma linha só quando fase ou potências mudam.
    public function up(): void
    {
        Schema::create('usina_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usina_id')->constrained('usinas')->cascadeOnDelete();
            $table->foreignId('importacao_id')->constrained('importacoes')->cascadeOnDelete();
            $table->string('fase', 60)->nullable();
            $table->decimal('potencia_outorgada_kw', 14, 2)->nullable();
            $table->decimal('potencia_fiscalizada_kw', 14, 2)->nullable();
            $table->decimal('garantia_fisica_kw', 14, 2)->nullable();
            $table->date('data_entrada_operacao')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['usina_id', 'importacao_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usina_snapshots');
    }
};
