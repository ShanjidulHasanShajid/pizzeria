<?php

declare(strict_types=1);

namespace App\Modules\Shared\Application\Ports;

/**
 * Turns a complete HTML page into a PDF file (the bytes, nothing is saved).
 */
interface PdfGenerator
{
    /** A4, portrait. The HTML brings its own <style>; pictures and files from the internet are not loaded. */
    public function fromHtml(string $html): string;
}
