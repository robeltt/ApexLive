<?php

declare(strict_types=1);

namespace App\Service;

class TurnstileVerifier implements CaptchaVerifier
{
    public const VERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function __construct(
        private string $siteKey,
        private string $secretKey,
        private string $verifyUrl = self::VERIFY_URL
    ) {
    }

    public function siteKey(): string
    {
        return $this->siteKey;
    }

    public function verify(string $token, string $ip): bool
    {
        if ($token === '' || strlen($token) > 2048 || $this->secretKey === '') {
            return false;
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
                'content' => http_build_query([
                    'secret' => $this->secretKey,
                    'response' => $token,
                    'remoteip' => $ip,
                ]),
                'timeout' => 5,
                'ignore_errors' => true,
            ],
        ]);

        $body = @file_get_contents($this->verifyUrl, false, $context);
        if ($body === false) {
            error_log('Turnstile verification request failed.');

            return false;
        }

        $result = json_decode($body, true);
        if (!is_array($result) || ($result['success'] ?? false) !== true) {
            error_log('Turnstile rejected a token: ' . implode(', ', (array) ($result['error-codes'] ?? ['invalid response'])));

            return false;
        }

        return true;
    }
}