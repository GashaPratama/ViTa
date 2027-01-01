<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WhatsAppService
{
    public function normalizePhoneNumber(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', trim($phone)) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function sendMessage(string $phoneNumber, string $message, bool $withWatermark = true): bool
    {
        $normalizedPhone = $this->normalizePhoneNumber($phoneNumber);
        $token = (string) config('services.fonnte.token', '');
        $url = (string) config('services.fonnte.url', 'https://api.fonnte.com/send');

        if ($normalizedPhone === '') {
            Log::warning('WhatsAppService: nomor tujuan kosong setelah normalisasi.');

            return false;
        }

        if ($token === '') {
            Log::warning('WhatsAppService: FONNTE_TOKEN belum dikonfigurasi.');

            return false;
        }

        $trimmedMessage = rtrim($message);
        $watermark = '_- Dijawab otomatis oleh VITA_';
        if ($withWatermark && ! str_ends_with($trimmedMessage, $watermark)) {
            $finalMessage = $trimmedMessage."\n\n".$watermark;
        } else {
            $finalMessage = $trimmedMessage;
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => $token,
                ])
                ->post($url, [
                    'target' => $normalizedPhone,
                    'message' => $finalMessage,
                ]);

            if (! $response->successful()) {
                Log::warning('WhatsAppService: gagal mengirim pesan via Fonnte.', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                    'target' => $normalizedPhone,
                ]);

                return false;
            }

            $payload = $response->json();

            if (is_array($payload) && array_key_exists('status', $payload) && $payload['status'] === false) {
                Log::warning('WhatsAppService: Fonnte mengembalikan status false.', [
                    'response' => $payload,
                    'target' => $normalizedPhone,
                ]);

                return false;
            }

            return true;
        } catch (\Throwable $exception) {
            Log::warning('WhatsAppService: exception saat mengirim pesan WhatsApp.', [
                'error' => $exception->getMessage(),
                'target' => $normalizedPhone,
            ]);

            return false;
        }
    }
}
