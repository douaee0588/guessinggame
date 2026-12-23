<?php
declare(strict_types=1);

/** Constantes et fonctions propres à ces pages. */

function assistant_reply(int $status, array $payload): Illuminate\Http\JsonResponse
{
    return synkra_json($status, $payload);
}
