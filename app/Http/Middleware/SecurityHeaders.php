<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Pasang header keamanan dasar pada setiap respons web.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Cegah browser menebak tipe konten selain yang dikirim server.
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // Cegah halaman ini dibingkai situs lain (clickjacking).
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Jangan bocorkan URL internal ke situs tujuan saat pengguna berpindah.
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        return $response;
    }
}
