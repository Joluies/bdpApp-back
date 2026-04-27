<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CorsMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $allowedOrigins = [
            'http://localhost:3000',
            'http://localhost:3001',
            'http://localhost:8080',
            'http://localhost:5173',
            'http://127.0.0.1:3000',
            'http://127.0.0.1:3001',
            'http://127.0.0.1:8080',
            'http://127.0.0.1:5173',
            'https://api.bebidasdelperuapp.com',
            'https://bebidasdelperuapp.com',
            'https://www.bebidasdelperuapp.com',
        ];

        $origin = $request->header('Origin');

        // Verificar si el origin está en la lista permitida
        $isAllowedOrigin = false;
        foreach ($allowedOrigins as $allowedOrigin) {
            if ($origin === $allowedOrigin) {
                $isAllowedOrigin = true;
                break;
            }
        }

        // Para desarrollo, permitir cualquier localhost
        if (strpos($origin, 'localhost') !== false || strpos($origin, '127.0.0.1') !== false) {
            $isAllowedOrigin = true;
        }

        if ($isAllowedOrigin) {
            $response = $next($request);
            
            $response->header('Access-Control-Allow-Origin', $origin);
            $response->header('Access-Control-Allow-Credentials', 'true');
            $response->header('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS, HEAD');
            $response->header('Access-Control-Allow-Headers', 'Accept, Accept-Language, Content-Language, Content-Type, Authorization, X-CSRF-Token, X-Requested-With');
            $response->header('Access-Control-Max-Age', '86400');
            
            return $response;
        }

        return $next($request);
    }
}
