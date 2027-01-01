<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class QrCode
{
    private const SIZE = 600;

    /**
     * A complete SVG document; the medium correction level survives small print damage.
     */
    public static function svg(string $content): string
    {
        $renderer = new ImageRenderer(new RendererStyle(self::SIZE), new SvgImageBackEnd);

        return (new Writer($renderer))->writeString($content, ecLevel: ErrorCorrectionLevel::M());
    }

    public static function dataUri(string $content): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode(self::svg($content));
    }
}
