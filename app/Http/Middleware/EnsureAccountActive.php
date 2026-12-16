<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /** Akun yang disuspend saat sedang login langsung dikeluarkan. */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isSuspended()) {
            $alasan = $user->alasan_suspend;
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'login' => 'Akun Anda disuspend.'.($alasan ? " Alasan: {$alasan}." : '').' Hubungi admin DAK.',
            ]);
        }

        return $next($request);
    }
}
