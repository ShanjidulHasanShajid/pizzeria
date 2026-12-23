<?php

declare(strict_types=1);

use App\Modules\Shared\Application\Ports\PdfGenerator;
use App\Modules\Shared\Infrastructure\Adapters\DompdfPdfGenerator;

it('makes a PDF from HTML', function (): void {
    expect(app(PdfGenerator::class)->fromHtml('<p>Hello</p>'))
        ->toStartWith('%PDF-')
        ->toContain('DejaVuSans')
        ->not->toContain('NotoSansBengali');
});

it('takes the second font for the taka sign and Bangla letters', function (string $html): void {
    expect(app(PdfGenerator::class)->fromHtml($html))->toContain('NotoSansBengali');
})->with(['normal' => '<p>৳450</p>', 'bold' => '<p><strong>৳450</strong></p>', 'Bangla' => '<p>ঢাকা</p>']);

it('reads no other files of the server', function (): void {
    $logo = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
    $file = storage_path('framework/testing/secret.png');
    file_put_contents($file, base64_decode(substr($logo, 22)));

    try {
        $inside = app(PdfGenerator::class)->fromHtml('<img src="'.$logo.'">');
        $outside = app(PdfGenerator::class)->fromHtml('<img src="'.$file.'">');
    } finally {
        unlink($file);
    }

    // The same picture: allowed inside the page, refused as a file.
    expect($inside)->toContain('/Subtype /Image')
        ->and($outside)->not->toContain('/Subtype /Image');
});

it('says so when the font is missing', function (): void {
    (new DompdfPdfGenerator(storage_path('framework/testing'), storage_path('framework/testing/no-fonts')))->fromHtml('<p>৳</p>');
})->throws(RuntimeException::class, 'NotoSansBengali-Regular.ttf');
