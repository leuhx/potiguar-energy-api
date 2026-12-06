<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Usina extends Model
{
    protected $guarded = [];

    protected $casts = [
        'geracao_qualificada' => 'boolean',
        'data_entrada_operacao' => 'date',
        'vigencia_inicio' => 'date',
        'vigencia_fim' => 'date',
        'potencia_outorgada_kw' => 'decimal:2',
        'potencia_fiscalizada_kw' => 'decimal:2',
        'garantia_fisica_kw' => 'decimal:2',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'avisos' => 'array',
    ];

    public function municipios(): BelongsToMany
    {
        return $this->belongsToMany(Municipio::class, 'usina_municipio')
            ->withPivot(['nome_bruto', 'uf_bruta'])
            ->withTimestamps();
    }

    public function snapshots(): HasMany
    {
        return $this->hasMany(UsinaSnapshot::class);
    }

    public function ultimaImportacao(): BelongsTo
    {
        return $this->belongsTo(Importacao::class, 'ultima_importacao_id');
    }

    public function scopeDoTipo(Builder $query, string $tipo): Builder
    {
        return $query->where('tipo_geracao', $tipo);
    }

    public function scopeEmOperacao(Builder $query): Builder
    {
        return $query->where('fase', 'Operação');
    }
}
