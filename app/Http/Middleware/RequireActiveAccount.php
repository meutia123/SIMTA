<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (strtolower(trim((string) $user->role)) === 'mahasiswa'
            && $user->account_status !== 'approved'
            && ! $user->hasVerifiedEmail()) {
            return redirect()->route('verification.notice');
        }

        if ($user->account_status !== 'approved') {
            return redirect()->route('account.status');
        }

        return $next($request);
    }
}
