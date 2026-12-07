<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UsinaIndexRequest;
use App\Http\Resources\Api\V1\UsinaResource;
use App\Models\Usina;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UsinaController extends Controller
{
    public function index(UsinaIndexRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $usinas = Usina::query()
            ->with('municipios')
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('nome', 'like', "%{$search}%")
                        ->orWhere('ceg', 'like', "%{$search}%");
                });
            })
            ->when($filters['uf'] ?? null, fn (Builder $query, string $uf) => $query->where('uf', strtoupper($uf)))
            ->when($filters['tipo_geracao'] ?? null, fn (Builder $query, string $tipo) => $query->where('tipo_geracao', $tipo))
            ->when($filters['fase'] ?? null, fn (Builder $query, string $fase) => $query->where('fase', $fase))
            ->when($filters['municipio_id'] ?? null, fn (Builder $query, int $municipioId) => $query->whereHas(
                'municipios',
                fn (Builder $municipios) => $municipios->whereKey($municipioId),
            ))
            ->orderBy('nome')
            ->orderBy('ceg')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return UsinaResource::collection($usinas);
    }

    public function show(Usina $usina): UsinaResource
    {
        return new UsinaResource($usina->load('municipios'));
    }
}
