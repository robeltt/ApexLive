<?php

declare(strict_types=1);

namespace App\Service;

interface CaptchaVerifier
{
    public function siteKey(): string;

    public function verify(string $token, string $ip): bool;
}