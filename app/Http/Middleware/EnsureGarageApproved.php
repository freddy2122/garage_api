<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGarageApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if ($user->role !== 'garage') {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $garage = $user->garage;

        if (!$garage) {
            return response()->json(['message' => 'Garage profile not found.'], 404);
        }

        if ($garage->status !== 'approved') {
            return response()->json([
                'message' => 'Account not approved yet.',
                'status' => $garage->status,
            ], 403);
        }

        return $next($request);
    }
}
