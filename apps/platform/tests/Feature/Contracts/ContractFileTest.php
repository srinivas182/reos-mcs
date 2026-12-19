<?php

declare(strict_types=1);

use App\Authorization\Role;
use App\ContractReview\SampleContract;
use App\Enums\OrganisationType;
use App\Models\ContractReview;
use App\Models\Deal;
use App\Models\Organisation;
use App\Models\User;
use App\Support\SimplePdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->travelTo('2026-11-24 15:00:00');
    Storage::fake(config()->string('reos.content.disk'));
    Notification::fake();
    $this->lone = Organisation::factory()->ofType(OrganisationType::Brokerage)->create(['name' => 'Lone Star Realty', 'states' => ['TX']]);
    $this->james = User::factory()->withRole(Role::Agent, $this->lone)->create(['name' => 'James Miller']);
    $this->deal = Deal::query()->create(['uuid' => (string) Str::uuid7(), 'user_id' => $this->james->id, 'source' => 'reos', 'property' => '1420 Pecan St, Austin', 'side' => 'buy', 'stage' => 'under_contract', 'parties' => [], 'documents' => []]);
});

// S23.13, Usha 16: "View the contract" opens the uploaded PDF, with or without a deal.
it('opens the uploaded contract', function (bool $withDeal) {
    $file = UploadedFile::fake()->createWithContent('qa-dummy-contract.pdf', SampleContract::pdf());
    $review = $this->actingAs($this->james)->post('/api/v1/contracts', array_filter(['file' => $file, 'deal_id' => $withDeal ? $this->deal->id : null]), ['Accept' => 'application/json'])->assertCreated()->json('data');

    $this->get("/contracts/{$review['id']}/file")->assertOk()->assertHeader('Content-Type', 'application/pdf');
})->with(['no deal' => false, 'with a deal' => true]);

it('says the file is gone instead of an error page when it is no longer stored (Usha 16)', function () {
    $review = $this->actingAs($this->james)->post('/api/v1/contracts', ['file' => UploadedFile::fake()->createWithContent('c.pdf', SampleContract::pdf())], ['Accept' => 'application/json'])->assertCreated()->json('data');
    Storage::disk(config()->string('reos.content.disk'))->delete(ContractReview::query()->where('uuid', $review['id'])->value('path'));

    $this->get("/contracts/{$review['id']}/file")->assertRedirect("/contracts/{$review['id']}")
        ->assertInertiaFlash('toast.message', "The contract file isn't stored anymore. Upload it again to view it.");
});

// S23.13, Usha 17: labels broken over lines still read, and an unread line is never "$0.00".
it('reads the cash portion when the PDF breaks its label over lines', function () {
    $pages = SampleContract::pages(['cash' => '85,000.00', 'financing' => '340,000.00', 'price' => '435,000.00']);
    $pages = array_map(static fn (string $p): string => str_replace(['Cash portion of Sales Price', 'Sales Price (Sum of A and B)'], ["Cash  portion of\nSales Price", "Sales\nPrice (Sum of A and B)"], $p), $pages);
    $file = UploadedFile::fake()->createWithContent('qa.pdf', SimplePdf::pages(array_values($pages)));
    $review = $this->actingAs($this->james)->post('/api/v1/contracts', ['file' => $file], ['Accept' => 'application/json'])->assertCreated()->json('data');

    expect(collect($review['findings'])->firstWhere('code', 'price_math')['detail'])
        ->toBe("Cash \$85,000.00 plus financing \$340,000.00 isn't the sales price of \$435,000.00.");
});

it('does not add up the price when the cash portion could not be read', function () {
    $pages = array_map(static fn (string $p): string => str_replace('Cash portion of Sales Price payable by Buyer at closing: $ 88,000.00', 'Cash payable by Buyer at closing: see addendum', $p), SampleContract::pages());
    $file = UploadedFile::fake()->createWithContent('qa.pdf', SimplePdf::pages(array_values($pages)));
    $review = $this->actingAs($this->james)->post('/api/v1/contracts', ['file' => $file], ['Accept' => 'application/json'])->assertCreated()->json('data');

    expect(collect($review['findings'])->pluck('code')->all())->not->toContain('price_math');
});
