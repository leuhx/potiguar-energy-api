<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\MunicipioIndexRequest;
use App\Http\Requests\Api\V1\MunicipioUsinasRequest;
use App\Http\Resources\Api\V1\MunicipioResource;
use App\Http\Resources\Api\V1\UsinaResource;
use App\Models\Municipio;
use App\Services\Usinas\ResumoUsinas;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder as QueryBuilder;

class MunicipioController extends Controller
{
    public function index(MunicipioIndexRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $municipios = Municipio::query()
            ->when($filters['search'] ?? null, function (EloquentBuilder $query, string $search): void {
                $query->where(function (EloquentBuilder $query) use ($search): void {
                    $query->where('nome', 'like', "%{$search}%")
                        ->orWhere('codigo_ibge', 'like', "%{$search}%");
                });
            })
            ->when($filters['uf'] ?? null, fn (EloquentBuilder $query, string $uf) => $query->where('uf', strtoupper($uf)))
            ->orderBy('uf')
            ->orderBy('nome')
            ->paginate($filters['per_page'] ?? 15)
            ->withQueryString();

        return MunicipioResource::collection($municipios);
    }

    public function usinas(MunicipioUsinasRequest $request, Municipio $municipio): AnonymousResourceCollection
    {
        $usinas = $municipio->usinas()
            ->with('municipios')
            ->orderBy('usinas.nome')
            ->orderBy('usinas.ceg')
            ->paginate($request->validated()['per_page'] ?? 15)
            ->withQueryString();

        return UsinaResource::collection($usinas);
    }

    public function indicadores(Municipio $municipio, ResumoUsinas $resumoUsinas): JsonResponse
    {
        $query = DB::table('usinas')
            ->whereExists(function (QueryBuilder $query) use ($municipio): void {
                $query->selectRaw('1')
                    ->from('usina_municipio')
                    ->whereColumn('usina_municipio.usina_id', 'usinas.id')
                    ->where('usina_municipio.municipio_id', $municipio->id);
            });

        return response()->json([
            'data' => $resumoUsinas->resumir($query),
            'meta' => [
                'unidade_potencia' => 'kW',
                'municipio' => [
                    'codigo_ibge' => $municipio->codigo_ibge,
                    'nome' => $municipio->nome,
                    'uf' => $municipio->uf,
                ],
            ],
        ]);
    }
}
