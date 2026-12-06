<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usinas', function (Blueprint $table) {
            $table->id();

            // CodCEG, ex.: UTE.GN.RN.028225-1.1 (chave do upsert; conferir unicidade no dataset completo).
            $table->string('ceg', 40)->unique();
            // IdeNucleoCEG: string para preservar o zero à esquerda (ex.: 028225).
            $table->string('nucleo_ceg', 10)->nullable()->index();
            $table->string('nome');
            $table->char('uf', 2)->index();

            // Valores observados: UTE, EOL (esperados também UFV, CGH, PCH, UHE...). Não usar enum.
            $table->string('tipo_geracao', 10)->index();
            // Valor observado nas amostras: "Operação". Outras fases ainda não vistas.
            $table->string('fase', 60)->nullable()->index();

            // Hierarquia observada: origem (Fóssil) > fonte (Petróleo) > nome da fonte (Óleo Diesel).
            $table->string('origem_combustivel', 60)->nullable();
            $table->string('fonte_combustivel', 80)->nullable();
            $table->string('nome_fonte_combustivel', 80)->nullable();

            // Autorização | Registro
            $table->string('tipo_outorga', 40)->nullable();
            $table->boolean('geracao_qualificada')->nullable();
            // Texto bruto, ex.: "100% para EMPRESA X (PIE)". Pode ser quebrado em donos numa fase futura.
            $table->text('regime_participacao')->nullable();
            $table->string('sub_bacia')->nullable();

            $table->date('data_entrada_operacao')->nullable()->index();
            // Nulas nas usinas de tipo "Registro".
            $table->date('vigencia_inicio')->nullable();
            $table->date('vigencia_fim')->nullable();

            $table->decimal('potencia_outorgada_kw', 14, 2)->nullable();
            $table->decimal('potencia_fiscalizada_kw', 14, 2)->nullable();
            $table->decimal('garantia_fisica_kw', 14, 2)->nullable();

            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();

            $table->string('municipios_raw', 500)->nullable();
            // Lista de códigos de aviso de qualidade gerados pelo SigaParser (ou null).
            $table->jsonb('avisos')->nullable();

            $table->foreignId('ultima_importacao_id')->nullable()
                ->constrained('importacoes')->nullOnDelete();
            $table->timestamps();

            $table->index(['tipo_geracao', 'fase']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usinas');
    }
};
