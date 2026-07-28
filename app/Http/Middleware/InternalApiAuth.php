<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class InternalApiAuth
{
    public function handle(Request $request, Closure $next)
    {
        $secret = $request->header('X-Internal-Secret');
        
        if ($secret !== env('INTERNAL_API_SECRET')) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }
        
        return $next($request);
    }
}
