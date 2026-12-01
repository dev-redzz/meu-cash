<?php

use App\Support\Tenant;
use Illuminate\Support\Carbon;

if (! function_exists('money')) {
    function money(float|int|string|null $value): string
    {
        return 'R$ '.number_format((float) $value, 2, ',', '.');
    }
}

if (! function_exists('date_br')) {
    function date_br(mixed $date, bool $withTime = false): string
    {
        if (blank($date)) {
            return '—';
        }

        $date = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

        return $date->format($withTime ? 'd/m/Y H:i' : 'd/m/Y');
    }
}

if (! function_exists('to_decimal')) {
    function to_decimal(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return round((float) $value, 2);
        }

        $value = preg_replace('/[^\d,.\-]/', '', (string) $value);

        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $value)) {
            $value = str_replace('.', '', $value);
        }

        return is_numeric($value) ? round((float) $value, 2) : null;
    }
}

if (! function_exists('only_digits')) {
    function only_digits(?string $value): string
    {
        return preg_replace('/\D/', '', (string) $value);
    }
}

if (! function_exists('tenant')) {
    function tenant(): Tenant
    {
        return app(Tenant::class);
    }
}

if (! function_exists('tenant_id')) {
    function tenant_id(): ?int
    {
        return app(Tenant::class)->id();
    }
}

if (! function_exists('public_url')) {
    /** Endereço público do sistema (APP_URL), usado nos avisos do Mercado Pago. */
    function public_url(string $path): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim($path, '/');
    }
}

if (! function_exists('phone_br')) {
    /** Telefone legível: 99991112222 → (99) 99111-2222. O que não for número brasileiro volta como veio. */
    function phone_br(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        if (strlen($digits) > 11 && str_starts_with($digits, '55')) {
            $digits = substr($digits, 2);
        }

        return match (strlen($digits)) {
            11 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 5), substr($digits, 7)),
            10 => sprintf('(%s) %s-%s', substr($digits, 0, 2), substr($digits, 2, 4), substr($digits, 6)),
            default => (string) $phone,
        };
    }
}
