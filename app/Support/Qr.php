<?php

namespace App\Support;

use App\Models\Equipment;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** QR codes as inline SVG (no GD or Imagick needed). */
class Qr
{
    public static function svg(string $text, int $size = 120): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($text);

        // Drop the XML declaration so the SVG can be placed inline in HTML.
        return trim(preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }

    /** The address a phone opens when it scans an equipment label. */
    public static function equipmentUrl(Equipment $equipment): string
    {
        $base = rtrim((string) config('labtrack.public_url'), '/');

        return $base !== ''
            ? $base.route('equipment.show', $equipment, false)
            : route('equipment.show', $equipment);
    }

    /** True when labels would point at "localhost", which phones cannot open. */
    public static function usesLocalAddress(): bool
    {
        $base = (string) config('labtrack.public_url') ?: url('/');
        $host = parse_url($base, PHP_URL_HOST);

        return in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }
}
