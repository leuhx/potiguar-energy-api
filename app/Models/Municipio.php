<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Municipio extends Model
{
    protected $guarded = [];

    public function usinas(): BelongsToMany
    {
        return $this->belongsToMany(Usina::class, 'usina_municipio')
            ->withPivot(['nome_bruto', 'uf_bruta'])
            ->withTimestamps();
    }
}
