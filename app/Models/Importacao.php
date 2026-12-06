<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Importacao extends Model
{
    // O plural automático do Laravel geraria "importacaos".
    protected $table = 'importacoes';

    protected $guarded = [];

    protected $casts = [
        'data_geracao_dataset' => 'date',
        'iniciada_em' => 'datetime',
        'finalizada_em' => 'datetime',
    ];
}
