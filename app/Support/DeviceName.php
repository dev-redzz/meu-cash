<?php

namespace App\Support;

/** Nome amigável do aparelho a partir do navegador: "Chrome no Android". */
class DeviceName
{
    /** @return array{0: string, 1: string} [nome, ícone] */
    public static function from(?string $userAgent): array
    {
        $ua = (string) $userAgent;
        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') => 'Opera',
            str_contains($ua, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Firefox/') || str_contains($ua, 'FxiOS/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navegador',
        };
        $system = match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iPhone/iPad',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'aparelho',
        };

        return [$browser.' no '.$system, in_array($system, ['Android', 'iPhone/iPad'], true) ? 'phone' : 'monitor'];
    }

    /** Chave curta para identificar uma sessão no HTML sem expor o id dela. */
    public static function sessionKey(string $sessionId): string
    {
        return substr(hash_hmac('sha256', $sessionId, (string) config('app.key')), 0, 20);
    }
}
