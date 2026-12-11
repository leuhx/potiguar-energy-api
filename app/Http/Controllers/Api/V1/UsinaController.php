<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UsinaIndexRequest;
use App\Http\Requests\Api\V1\UsinaMapaRequest;
use App\Http\Resources\Api\V1\UsinaMapaResource;
use App\Http\Resources\Api\V1\UsinaResource;
use App\Http\Resources\Api\V1\UsinaSnapshotResource;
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

    public function mapa(UsinaMapaRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $usinas = Usina::query()
            ->select([
                'id',
                'ceg',
                'nome',
                'uf',
                'tipo_geracao',
                'fase',
                'potencia_outorgada_kw',
                'potencia_fiscalizada_kw',
                'garantia_fisica_kw',
                'latitude',
                'longitude',
            ])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($filters['uf'] ?? null, fn (Builder $query, string $uf) => $query->where('uf', strtoupper($uf)))
            ->when($filters['tipo_geracao'] ?? null, fn (Builder $query, string $tipo) => $query->where('tipo_geracao', $tipo))
            ->when($filters['fase'] ?? null, fn (Builder $query, string $fase) => $query->where('fase', $fase))
            ->when($filters['municipio_id'] ?? null, fn (Builder $query, int $municipioId) => $query->whereHas(
                'municipios',
                fn (Builder $municipios) => $municipios->whereKey($municipioId),
            ))
            ->orderBy('uf')
            ->orderBy('nome')
            ->orderBy('ceg')
            ->get();

        return UsinaMapaResource::collection($usinas)->additional([
            'meta' => [
                'unidade_potencia' => 'kW',
                'quantidade_usinas' => $usinas->count(),
                'filtros' => $filters,
                'observacao' => 'Somente usinas com latitude e longitude preenchidas são incluídas.',
            ],
        ]);
    }

    public function historico(Usina $usina): AnonymousResourceCollection
    {
        $snapshots = $usina->snapshots()
            ->with('importacao')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        return UsinaSnapshotResource::collection($snapshots)->additional([
            'meta' => [
                'tipo' => 'eventos_de_alteracao',
                'usina' => [
                    'ceg' => $usina->ceg,
                    'nome' => $usina->nome,
                ],
                'observacao' => 'O histórico contém apenas snapshots registrados quando fase, potências ou data de entrada em operação mudaram.',
            ],
        ]);
    }
}
