<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin wrapper over the M-PESA Daraja API. Only credentials from config/services
 * (which read .env) are used — nothing secret is hard-coded.
 *
 * Sandbox supports RECEIVING money (C2B). Paying out (B2C) needs production access
 * we don't have, so payouts are simulated elsewhere.
 */
class MpesaService
{
    public function __construct(
        protected array $config = [],
    ) {
        $this->config = $config ?: (array) config('services.mpesa');
    }

    /**
     * OAuth access token, cached just under its 1-hour lifetime.
     */
    public function accessToken(): string
    {
        return Cache::remember('mpesa.access_token', now()->addMinutes(55), function (): string {
            $key = $this->config['consumer_key'] ?? null;
            $secret = $this->config['consumer_secret'] ?? null;

            if (! $key || ! $secret) {
                throw new RuntimeException('M-PESA consumer key/secret are not set in .env.');
            }

            $response = Http::withBasicAuth($key, $secret)
                ->get($this->url('/oauth/v1/generate'), ['grant_type' => 'client_credentials']);

            if ($response->failed() || ! $response->json('access_token')) {
                throw new RuntimeException('Failed to obtain an M-PESA access token.');
            }

            return $response->json('access_token');
        });
    }

    /**
     * Register the Validation and Confirmation URLs for our paybill/till. Run once
     * (and whenever the URLs change) via `php artisan mpesa:register-urls`.
     */
    public function registerC2bUrls(): array
    {
        $payload = [
            'ShortCode' => $this->c2bShortcode(),
            'ResponseType' => 'Completed', // still credit us if our endpoint is unreachable
            'ConfirmationURL' => $this->config['confirmation_url'] ?? null,
            'ValidationURL' => $this->config['validation_url'] ?? null,
        ];

        // NOTE: no ->throw() — we WANT to see Daraja's error body (errorCode/errorMessage)
        // on a 400/500, not have it swallowed by an exception.
        $response = $this->authed()->post($this->url('/mpesa/c2b/v1/registerurl'), $payload);

        return [
            'sent' => $payload,                                  // exactly what we posted
            'status' => $response->status(),
            'ok' => $response->successful(),
            'body' => $response->json() ?? $response->body(),    // full body (JSON or raw)
        ];
    }

    /**
     * Trigger a fake customer payment in SANDBOX so we can exercise the C2B
     * confirmation endpoint end-to-end without a phone.
     */
    public function simulateC2bPayment(string $msisdn, int|float $amount, string $billRef): array
    {
        $response = $this->authed()->post($this->url('/mpesa/c2b/v1/simulate'), [
            'ShortCode' => $this->c2bShortcode(),
            'CommandID' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'Msisdn' => $msisdn,
            'BillRefNumber' => $billRef,
        ]);

        return [
            'status' => $response->status(),
            'ok' => $response->successful(),
            'body' => $response->json() ?? $response->body(),
        ];
    }

    /**
     * The C2B paybill/till. Falls back to the general shortcode. Keep this SEPARATE
     * from the STK shortcode (174379 in sandbox) — C2B uses a 600xxx test shortcode.
     */
    protected function c2bShortcode(): ?string
    {
        return $this->config['c2b_shortcode'] ?? $this->config['shortcode'] ?? null;
    }

    protected function authed(): PendingRequest
    {
        return Http::withToken($this->accessToken())->acceptJson();
    }

    protected function url(string $path): string
    {
        return rtrim($this->config['base_url'] ?? 'https://sandbox.safaricom.co.ke', '/').$path;
    }
}
