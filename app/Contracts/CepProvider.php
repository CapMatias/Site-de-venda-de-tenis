<?php

namespace App\Contracts;

use App\Data\CepResult;
use App\Exceptions\CepLookupFailed;

interface CepProvider
{
    /**
     * @param  string  $cep  8 digits
     * @return CepResult|null null when the CEP does not exist
     *
     * @throws CepLookupFailed when the service is down, slow or returns garbage
     */
    public function lookup(string $cep): ?CepResult;
}
