<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Logo da loja usada no termo de garantia e no comprovante (PDF).
 * Guardada sempre em JPG: o servidor não tem a extensão GD, que o gerador de PDF exige para PNG.
 * O navegador converte a imagem enviada para JPG antes de mandar.
 */
class DocumentLogo
{
    public const MAX_BYTES = 800_000;

    public static function path(): ?string
    {
        $path = Setting::get('document_logo');

        return $path && Storage::disk('local')->exists($path) ? $path : null;
    }

    public static function dataUri(): ?string
    {
        $path = self::path();

        return $path ? 'data:image/jpeg;base64,'.base64_encode(Storage::disk('local')->get($path)) : null;
    }

    /** Logo pronta para o PDF, já com largura e altura que cabem na caixa. */
    public static function forPdf(int $maxW, int $maxH): ?array
    {
        $path = self::path();
        if (! $path) {
            return null;
        }
        $bytes = Storage::disk('local')->get($path);
        [$w, $h] = @getimagesizefromstring($bytes) ?: [$maxW, $maxH];
        $scale = min($maxW / max($w, 1), $maxH / max($h, 1));

        $bg = self::background();

        return ['src' => 'data:image/jpeg;base64,'.base64_encode($bytes), 'w' => (int) round($w * $scale), 'h' => (int) round($h * $scale), 'bg' => $bg, 'dark' => self::isDark($bg)];
    }

    /** Cor do fundo da logo: o cabeçalho do termo usa essa cor, para a logo não ficar dentro de um quadrado. */
    public static function background(): string
    {
        $bg = (string) Setting::get('document_logo_bg');

        return preg_match('/^#[0-9a-f]{6}$/i', $bg) ? strtolower($bg) : '#ffffff';
    }

    public static function setBackground(?string $bg): void
    {
        if ($bg !== null && preg_match('/^#[0-9a-f]{6}$/i', $bg)) {
            Setting::put('document_logo_bg', strtolower($bg));
        }
    }

    public static function isDark(string $hex): bool
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 150;
    }

    /** Recebe "data:image/jpeg;base64,..." e guarda. Devolve mensagem de erro ou null. */
    public static function store(string $dataUrl): ?string
    {
        if (! preg_match('#^data:image/jpeg;base64,([A-Za-z0-9+/=]+)$#', $dataUrl, $m)) {
            return 'Não consegui ler a imagem. Tente outro arquivo (PNG ou JPG).';
        }
        $bytes = base64_decode($m[1], true);
        if ($bytes === false || strlen($bytes) > self::MAX_BYTES) {
            return 'A imagem ficou grande demais. Tente uma logo menor.';
        }
        $info = @getimagesizefromstring($bytes);
        if (! str_starts_with($bytes, "\xFF\xD8\xFF") || ! $info || $info[2] !== IMAGETYPE_JPEG || $info[0] < 40 || $info[1] < 40) {
            return 'Não consegui ler a imagem. Tente outro arquivo (PNG ou JPG).';
        }

        self::remove();
        $path = 'documents/'.tenant_id().'/logo-'.Str::random(12).'.jpg';
        Storage::disk('local')->put($path, $bytes);
        Setting::put('document_logo', $path);

        return null;
    }

    public static function remove(): void
    {
        if ($old = Setting::get('document_logo')) {
            Storage::disk('local')->delete($old);
        }
        Setting::put('document_logo', '');
        Setting::put('document_logo_bg', '');
    }
}
