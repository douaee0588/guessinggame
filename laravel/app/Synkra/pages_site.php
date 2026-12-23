<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

function reservation_http_response(int $status, array $payload): Illuminate\Http\JsonResponse
{
    return synkra_json($status, $payload);
}
