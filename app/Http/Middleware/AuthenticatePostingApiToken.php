<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticatePostingApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expectedToken = (string) config('services.posting_api.token', '');

        if ($expectedToken === '') {
            return response()->json([
                'status'  => 'error',
                'message' => 'Posting API token belum dikonfigurasi di server.',
            ], 503);
        }

        $providedToken = $request->bearerToken();

        if (!is_string($providedToken) || $providedToken === '' || !hash_equals($expectedToken, $providedToken)) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthorized. Bearer token tidak valid atau tidak disertakan.',
            ], 401);
        }

        return $next($request);
    }
}

