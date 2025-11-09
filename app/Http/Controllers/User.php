<?php

namespace App\Http\Controllers;

use App\Models\Session as SessionModel;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\User as UserModel;
use App\Services\JWTService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Services\WEbHookService;

class User extends Controller
{
    private function getGeolocation($ipAddress){
        try{
           $response = Http::timeout(5)->get("https://api.ipquery.io/{$ipAddress}");
 
           if($response->successful()){
            $data = $response->json();
            return [
                'country' => $data['location']['country'] ?? null,
                'city' => $data['location']['city'] ?? null,
                'latitude' => $data['location']['latitude'] ?? null,
                'longitude' => $data['location']['longitude'] ?? null
            ];
           }
        }
        catch(\Exception $e){
            Log::warning('Error al obtener la geolocalizacion: ' . $e->getMessage());
        }
 
        /* return [
            'country' => null,
            'city' => null,
            'latitude' => null,
            'longitude' => null
        ]; */
    }
 
    public function register(Request $request)
    {
        // Validar los datos de entrada
        $validator = Validator::make($request->all(),[
            'name' => 'required|string|max:255|min:3',
            'lastname' => 'required|string|max:255|min:3',
            'email' => 'required|email|max:100|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'sometimes|in:manager,user'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'Validation Error',
                'messages' => $validator->errors()
            ], 422);
        }

        // Crear el usuario
        try{
            $user = UserModel::create([
                'name' => $request->name,
                'lastname' => $request->lastname,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'role' => $request->role ?? 'user',
                'is_active' => true,
                'login_attempts' => 0,
            ]);

//ENVIAR EMAIL DE BIENVENIDA USANDO WEBHOOK
            $webHookService = new WebHookService();
            $webHookService->sendWelcomeEmail([
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $request->name,
                    'lastname' => $request->lastname,
                    'email' => $request->email
                ]
            ]);

            return response()->json([
                'status' => 'Success',
                'message' => 'User registered successfully',
                'data' => $user
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'Database_Error',
                'message' => $e->getMessage()
            ], 500);
        }
            
    }

    public function login(Request $request , JWTService $jwtService)
    {
        // validar datos de entrada
        $validator = Validator::make($request->all(),[
            'email' => 'required|email|max:100',
            'password' => 'required|string|min:8',
            'ip_public' => 'required|ip'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'Validation Error',
                'errors' => $validator->errors()
            ], 422);
        }

        try{
            // Buscar el usuario por email
            $user = UserModel::where('email', $request->email)->first();
            if(!$user){
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'Invalid credentials'
                ], 401);
            }
            // verificar si el usuario esta activo
            if(!$user->is_active){
                return response()->json([
                    'status' => 'user_inactive',
                    'message' => 'User account is inactive. Please contact support.'
                ], 401);
            }
            // verificar si la cuenta esta bloqueada por intentos fallidos
            if($user->login_attempts >= 5){
                return response()->json([
                    'status' => 'account_locked',
                    'message' => 'Account locked due to multiple failed login attempts. Please reset your password or contact support.'
                ], 401);
            }
            //verificar la contraseña
            if(!Hash::check($request->password, $user->password)){
                // incrementar el contador de intentos fallidos
                $user->increment('login_attempts');
                return response()->json([
                    'status' => 'invalid_credentials',
                    'message' => 'Invalid credentials',
                    // 'attempts_remaining' => max(0, 5 - $user->login_attempts)
                ], 401);
            }

            // resetear el contador de intentos fallidos y actualizar la fecha de ultimo login
            $user->login_attempts = 0;
            $user->last_login = now();
            $user->save();

            /**Registrar session con localozacion */
            $ipAddress = $request->ip_public;

            $geoData = $this->getGeolocation($ipAddress);

            /**Registrar en la base de datos table sessions */
            SessionModel::create([
                'user_id' => $user->id,
                'ip_address' => $ipAddress,
                'country' => $geoData['country'],
                'city' => $geoData['city'],
                'latitude' => $geoData['latitude'],
                'longitude' => $geoData['longitude']
            ]);

            // generar token JWT
            $tokenPayload = [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ];
            
            $tokens = $jwtService->generateTokens($tokenPayload);

            // ENVIAR DATOS DE LA SESION USANDO WEBHOOK
            $webHookService = new WebHookService();
            $webHookService->sendLoginSession([
                'type' => 'login_session',
                'user' => [
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email
                ],
                'geolocation' => [
                    'ip_address' => $geoData['ip_address'] ?? 'unknown',
                    'country' => $geoData['country'] ?? 'unknown',
                    'city' => $geoData['city'] ?? 'unknown',
                    'latitude' => $geoData['latitude'] ?? 'unknown',
                    'longitude' => $geoData['longitude'] ?? 'unknown'
                ]
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'User logged in successfully',
                'data' => $tokens,
                'geoData' => $geoData
            ], 200);

        }catch(\Exception $e){
            return response()->json([
                'status' => 'Database_Error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    //endpoint privado para obtener datos del usuario por ID
    public function getUserById($id)
    {
        try {

            //Buscar por ID
            $user = UserModel::with('sessions')->find($id);
            //verificamos si existe
            if (!$user) {
                return response()->json([
                    'status' => 'user_not_found',
                    'message' => 'User not found'
                ], 404);
            }
//retornamos los datos del usuario
            return response()->json([
                'status' => 'success',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'lastname' => $user->lastname,
                    'email' => $user->email,
                    'role' => $user->role,
                    'is_active' => $user->is_active,
                    'login_attempts' => $user->login_attempts,
                    'last_login' => $user->last_login,
                    'created_at' => $user->created_at,
                    'updated_at' => $user->updated_at,
                    'sessions' => $user->sessions->map(function($session) {
                        return [
                            'id' => $session->id,
                            'ip_address' => $session->ip_address,
                            'country' => $session->country,
                            'city' => $session->city,
                            'latitude' => $session->latitude,
                            'longitude' => $session->longitude,
                            'created_at' => $session->created_at,
                            'updated_at' => $session->updated_at,
                        ];
                    })
                ]
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'Database_Error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function refreshToken(Request $request, JWTService $jwtService){
        //validar que exsta el token de refresco
        $validator = Validator::make($request->all(),[
            'refresh_token' => 'required|string'
        ]);
        if($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ], 422);
        }
        try{
            //Decodificar y verificar el token de refresco
            $decoded = $jwtService->decodeRefreshToken($request->refresh_token);
            //verificar que sea un refresh token
            if($decoded->type !== 'refresh_token'){
                return response()->json([
                    'status' => 'invalid_token',
                    'message' => 'Invalid refresh token'
                ], 401);
            }
            //Verificar que el usuario exista y que este activo
            $user = UserModel::find($decoded->user_id);
            if(!$user || !$user->is_active){
                return response()->json([
                    'status' => 'user_not_inactive',
                    'message' => 'Account inactive. please contact support.'
                ], 404);
            }
            //Generar nuevos tokens
            $tokenPayload = [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ];
            //generar nuevo access_token
            $accessToken = $jwtService->generateAccessToken($tokenPayload);
            return response()->json([
                'status' => 'success',
                'message' => 'Tokens refreshed successfully',
                'access_token' => $accessToken
            ], 200);
        }catch(\Exception $e){
            return response()->json([
                'status' => 'database_error',
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function validateAccessToken(Request $request, JWTService $jwtService){
        // Validar que exista el access token
        $validator = Validator::make($request->all(), [
            'access_token' => 'required|string'
        ]);
 
        if ($validator->fails()){
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()
            ],422);
        }
 
        try{
             // Decodificar el refresh token
            $decoded = $jwtService->decodeAccessToken($request->access_token);
 
            // Verifica que sea un refresh token
            if($decoded->type !== 'access_token'){
                return response()->json([
                    'status' => 'invalid_token',
                    'message' => 'Invalid token type'
                ], 401);
            }
            return response()->json([
                'status' => 'success',
                'message' => 'Access token is valid',
                'data' => $decoded
            ], 200);
        }
        catch(\Exception $e){
            return response()->json([
                'status' => 'access_token_invalid',
                'message' => 'Access token is invalid or expired'
            ], 401);
        }
    }
}

