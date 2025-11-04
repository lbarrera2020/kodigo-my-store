<?php

namespace App\Http\Middleware;

use App\Services\JWTService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class JWTAuthMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */

    protected $jwtService;

    public function __construct(JWTService$jwtService)
    {
        $this->jwtService = $jwtService;
    }

    public function handle(Request $request, Closure $next): Response
    {
        // Obtener el token JWT del encabezado Authorization
        $authHeader = $request->header('Authorization');
        if(!$authHeader || !str_starts_with($authHeader, 'Bearer ')){
            return response()->json([
                'error' => 'not_authenticated',
                'message' => 'Missing or invalid Authorization header.'
            ], 401);
        }

        // Extraer el token del encabezado (Bearer <token>)
        $token = substr($authHeader, strlen('Bearer '));

         // Validar el token JWT
        try {
            // Decodificar y validar el access token
            $decoded = $this->jwtService->decodeAccessToken($token);
            //verificar que sea un access token
            if($decoded->type !== 'access_token'){
                return response()->json([
                    'status' => 'not_authenticated',
                    'message' => 'Invalid token type.'
                ], 401);
            }

            //Agregar los datos del usuario al request
            $request->merge([
                'auth_user_id' => $decoded->user_id,
                'auth_user_email' => $decoded->email,
                'auth_user_role' => $decoded->role
            ]);

            return $next($request);
            
        } catch (\Exception $e) {
            return response()->json([
                'error' => 'not_authenticated',
                'message' => 'Invalid or expired access token.' . $e->getMessage()
            ], 401);
        }

        
    }
}
