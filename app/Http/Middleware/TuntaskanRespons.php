<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memberi tahu browser bahwa jawabannya sudah lengkap, supaya tidak ikut menunggu pekerjaan defer().
 * Tanpa ini, di Apache email yang terdaftar dijawab beberapa detik lebih lama daripada yang tidak.
 */
class TuntaskanRespons
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Content-Length', (string) strlen((string) $response->getContent()));
        $response->headers->set('Connection', 'close');

        return $response;
    }
}
