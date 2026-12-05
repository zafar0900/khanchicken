<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    // The mobile app is for customers only, an admin token or a deleted customer gets turned away
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || $user->role !== User::ROLE_CUSTOMER || ! $user->customer) {
            return response()->json(['message' => 'This account can\'t use the customer app.'], 403);
        }

        return $next($request);
    }
}
