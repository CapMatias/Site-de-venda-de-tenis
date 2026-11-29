<?php

namespace App\Http\Controllers\Store;

use App\Exceptions\CepLookupFailed;
use App\Http\Controllers\Controller;
use App\Services\CepLookup;
use Illuminate\Http\JsonResponse;

/** GET /cep/{cep} — address by CEP for the CepInput component (docs/03 §3.8). */
class CepController extends Controller
{
    public function __invoke(string $cep, CepLookup $lookup): JsonResponse
    {
        try {
            $result = $lookup->find($cep);
        } catch (CepLookupFailed) {
            return response()->json(['message' => 'Não conseguimos consultar o CEP agora. Preencha o endereço manualmente.'], 503);
        }

        return $result
            ? response()->json($result->toArray())
            : response()->json(['message' => 'CEP não encontrado.'], 404);
    }
}
