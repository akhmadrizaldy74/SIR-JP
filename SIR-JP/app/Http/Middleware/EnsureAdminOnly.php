<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        if (!$user || $user->isGuest() || $user->isPeserta() || $user->isKepalaPusat() || $user->isKeuangan()) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses modul ini.');
        }

        return $next($request);
    }
}
