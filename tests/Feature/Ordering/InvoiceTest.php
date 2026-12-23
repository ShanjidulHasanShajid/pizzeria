<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Persistence\Models\User;
use App\Modules\Ordering\Domain\Enums\OrderType;
use App\Modules\Ordering\Domain\Repositories\OrderRepository;
use App\Modules\Shared\Application\Ports\Clock;
use App\Modules\Shared\Application\Ports\PdfGenerator;
use App\Modules\Shared\Infrastructure\Adapters\FrozenClock;
use Tests\Unit\Ordering\Fakes\SampleOrder;

beforeEach(function (): void {
    $this->app->instance(Clock::class, FrozenClock::at('2026-11-26 12:10'));
    $this->orders = app(OrderRepository::class);
    $this->url = '/admin/orders/'.$this->orders->save(SampleOrder::placed());
    $this->actingAs(User::factory()->staff()->create());
    // A PDF is not readable for a test, so here the "PDF" is the HTML itself.
    $this->readable = fn () => $this->app->instance(PdfGenerator::class, new class implements PdfGenerator
    {
        public function fromHtml(string $html): string
        {
            return $html;
        }
    });
});

it('downloads a PDF file with the order number in its name', function (): void {
    $this->get($this->url)->assertSee("{$this->url}/invoice");

    $response = $this->get("{$this->url}/invoice")
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload('invoice-PZ-7K4M2Q.pdf');

    expect($response->getContent())->toStartWith('%PDF-')->toContain('NotoSansBengali');
});

it('shows who, what and how much, and nothing the staff wrote', function (): void {
    ($this->readable)();
    $this->patch("{$this->url}/status", ['status' => 'confirmed', 'note' => 'Difficult customer']);

    $this->get("{$this->url}/invoice")
        ->assertSeeInOrder(['Invoice', 'PZ-7K4M2Q', '26 November 2026, 12:00 PM', 'Rahim', '01712345678', 'rahim@example.com', 'Road 11', 'Banani', 'Cash on delivery, unpaid'])
        ->assertSeeInOrder(['Margherita', 'Medium', 'Crust: Thin, Dips: Garlic', '2', '৳450', '৳900', 'Fries', 'Beef Pie'])
        ->assertSeeInOrder(['Subtotal', '৳1,300', 'Delivery', '৳80', 'Total', '৳1,380', '(VAT and SD included)'])
        ->assertDontSee('Difficult customer')->assertDontSee('CANCELLED')->assertDontSee('Discount');
});

it('has the branch and no delivery fee for a pickup', function (): void {
    ($this->readable)();
    $id = $this->orders->save(SampleOrder::placed('PZ-333333', type: OrderType::Pickup));

    $this->get("/admin/orders/{$id}/invoice")
        ->assertSeeInOrder(['Pickup', 'Gulshan', 'Cash at pickup, unpaid', 'Subtotal', 'Total', '৳1,300'])
        ->assertDontSee('৳80');
});

it('says paid after the delivery, and cancelled after cancelling', function (): void {
    ($this->readable)();
    foreach (['confirmed', 'preparing', 'out_for_delivery', 'delivered'] as $status) {
        $this->patch("{$this->url}/status", ['status' => $status]);
    }
    $this->get("{$this->url}/invoice")->assertSee('Cash on delivery, paid');

    $other = '/admin/orders/'.$this->orders->save(SampleOrder::placed('PZ-333333'));
    $this->patch("{$other}/cancel", ['reason' => 'Out of dough']);
    $this->get("{$other}/invoice")->assertSee('CANCELLED');
});

it('shows HTML that a customer typed as plain text', function (): void {
    ($this->readable)();
    $id = $this->orders->save(SampleOrder::placed('PZ-333333', name: '<img src=x>'));

    $this->get("/admin/orders/{$id}/invoice")->assertSee('&lt;img src=x&gt;', false)->assertDontSee('<img', false);
});

it('is a 404 page without an order, and closed for customers and guests', function (): void {
    $this->get('/admin/orders/424242/invoice')->assertNotFound();

    $this->actingAs(User::factory()->create());
    $this->get("{$this->url}/invoice")->assertForbidden();

    auth()->logout();
    $this->get("{$this->url}/invoice")->assertRedirect('/login');
});
