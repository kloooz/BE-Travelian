<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.'
            ], 401);
        }

        if (!in_array($request->user()->role, $roles)) {
            // Also allow BOSS to access ADMIN routes automatically?
            // Or just explicit definitions: role:ADMIN,BOSS
            // Let's stick to explicit for clarity, or if BOSS is superuser:
            if ($request->user()->isBoss()) {
                // Boss access everything? or just let it pass
            } else {
                 return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized. This action requires ' . implode(' or ', $roles) . ' role.'
                ], 403);
            }
        }
        
        // If we want strict check (Boss must be mentioned explicitly):
        // Remove the isBoss check above if we want strictly compliant.
        // But "Boss" usually implies higher privilege. 
        // Let's stick to strict check for now to avoid confusion, but change logic to in_array.
        
        if (!in_array($request->user()->role, $roles)) {
             return response()->json([
                'success' => false,
                'message' => 'Unauthorized. This action requires ' . implode(' or ', $roles) . ' role.'
            ], 403);
        }

        if (!$request->user()->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Your account is inactive.'
            ], 403);
        }

        return $next($request);
    }
}
