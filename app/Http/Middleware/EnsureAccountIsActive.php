<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (
            $user?->isDeletionPending()
            && ! $request->routeIs(
                'account.deletion.pending',
                'account.deletion.cancel',
                'logout',
            )
        ) {
            return redirect()->route('account.deletion.pending');
        }

        return $next($request);
    }
}
