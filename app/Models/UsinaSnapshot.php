<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UsinaSnapshot extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'data_entrada_operacao' => 'date',
        'potencia_outorgada_kw' => 'decimal:2',
        'potencia_fiscalizada_kw' => 'decimal:2',
        'garantia_fisica_kw' => 'decimal:2',
    ];

    public function usina(): BelongsTo
    {
        return $this->belongsTo(Usina::class);
    }

    public function importacao(): BelongsTo
    {
        return $this->belongsTo(Importacao::class);
    }
}
