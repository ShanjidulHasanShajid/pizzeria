<?php

declare(strict_types=1);

namespace App\Modules\Shared\Infrastructure\Adapters;

use App\Modules\Shared\Application\Ports\PdfGenerator;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

/**
 * Uses DomPDF 3. Its own font (DejaVu Sans) has no taka sign and no Bangla letters, so Noto Sans
 * Bengali is the second font: DomPDF looks for each letter in the first font, then in the next.
 */
final class DompdfPdfGenerator implements PdfGenerator
{
    private const FONTS = '"DejaVu Sans", "Noto Sans Bengali"';

    private const BANGLA_FILES = ['normal' => 'NotoSansBengali-Regular.ttf', 'bold' => 'NotoSansBengali-Bold.ttf'];

    /**
     * @param  string  $fontFolder  where the font files are
     * @param  string  $cacheFolder  where DomPDF may keep what it has read from the fonts
     */
    public function __construct(
        private readonly string $fontFolder,
        private readonly string $cacheFolder,
    ) {}

    public function fromHtml(string $html): string
    {
        $pdf = new Dompdf($this->options());
        $this->addBanglaFont($pdf);

        $pdf->setPaper('A4');
        // Before the page's own styles, so a page can still choose another font.
        $css = 'body { font-family: '.self::FONTS.'; }';
        $pdf->getCss()->load_css($css);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        return (string) $pdf->output();
    }

    private function options(): Options
    {
        if (! is_dir($this->cacheFolder) && ! mkdir($this->cacheFolder, 0755, true) && ! is_dir($this->cacheFolder)) {
            throw new RuntimeException("Cannot create the folder {$this->cacheFolder}.");
        }

        $options = new Options;
        $options->setFontDir($this->cacheFolder);
        $options->setFontCache($this->cacheFolder);
        // Texts of customers are in the page: it may read only the fonts, and run nothing.
        $options->setChroot([$this->fontFolder]);
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setIsJavascriptEnabled(false);

        return $options;
    }

    private function addBanglaFont(Dompdf $pdf): void
    {
        foreach (self::BANGLA_FILES as $weight => $file) {
            $font = ['family' => 'Noto Sans Bengali', 'style' => 'normal', 'weight' => $weight];

            if (! $pdf->getFontMetrics()->registerFont($font, $this->fontFolder.'/'.$file)) {
                throw new RuntimeException("DomPDF cannot read the font {$file}.");
            }
        }
    }
}
