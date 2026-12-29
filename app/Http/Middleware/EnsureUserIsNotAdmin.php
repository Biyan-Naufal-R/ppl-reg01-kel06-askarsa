<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotAdmin
{
    /** Aksi pelamar/pemesan/penyedia/pemberi kerja tidak tersedia untuk administrator. */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isAdmin()) {
            abort(403, 'Aksi ini tidak tersedia untuk administrator.');
        }

        return $next($request);
    }
}
