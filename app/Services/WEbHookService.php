<?php
namespace App\Services;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\TestSize\Unknown;
 

class WEbHookService
{
    // Aquí puedpries implementar métodos para manejar webhooks.
    private const WELCOME_EMAIL_WEBHOOK = 'https://lbarrera.app.n8n.cloud/webhook/laravel-mail';

    public function sendWelcomeEmail(array $userData): bool
    {
        try {
            $payload = [
                'type' => 'welcome_new_user',
                'user' => [
                    'name' => $userData['name'],
                    'lastname' => $userData['lastname'],
                    'email' => $userData['email']
                ]
            ];

            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
                'API-KEY' => '3181E51A6C21FDF2BE244EBC4BBD3'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if ($response->successful()) {
                return false;
            }

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function sendLoginSession(array $sessionData): bool
    {
        try {
            $payload = [
                'type' => 'login_session',
                'user' => [
                    'name' => $sessionData['user']['name'],
                    'lastname' => $sessionData['user']['lastname'],
                    'email' => $sessionData['user']['email']
                ],
                'geolocation' => [
                    'ip_address' => $sessionData['geolocation']['ip_address'] ?? 'unknown',
                    'country' => $sessionData['geolocation']['country'] ?? 'unknown',
                    'city' => $sessionData['geolocation']['city'] ?? 'unknown',
                    'latitude' => $sessionData['geolocation']['latitude'] ?? 'unknown',
                    'longitude' => $sessionData['geolocation']['longitude'] ?? 'unknown'
                ]
            ];

            $response = Http::timeout(10)->withHeaders([
                'Content-Type' => 'application/json',
                'API-KEY' => '3181E51A6C21FDF2BE244EBC4BBD3'
            ])->post(self::WELCOME_EMAIL_WEBHOOK, $payload);

            if ($response->successful()) {
                return false;
            }

            return true;
        } catch (\Exception $e) {
            return false;
        }
    }
}