<?php

use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;

function companySettingsPayload(array $overrides = []): array
{
    return array_merge([
        'company_name' => 'Updated CCTV Shop',
        'company_name_kh' => 'ហាង ស៊ីស៊ីធីវី',
        'owner_name' => 'Sok Dara',
        'address' => '123 Street, Phnom Penh',
        'phone' => '023 555 555',
        'mobile' => '012 345 678',
        'email' => 'shop@example.com',
        'website' => 'https://example.com',
        'telegram' => '@myshop',
        'facebook' => 'facebook.com/myshop',
        'tax_number' => 'TAX-001',
        'business_registration' => 'REG-001',
        'invoice_prefix' => 'INV',
        'purchase_prefix' => 'PUR',
        'quotation_prefix' => 'QT',
        'currency' => 'USD',
        'currency_symbol' => '$',
        'timezone' => 'Asia/Phnom_Penh',
        'invoice_footer' => 'Thank you!',
        'warranty_policy' => '1 year warranty',
        'receipt_note' => 'No refund after 7 days',
        'is_active' => '1',
    ], $overrides);
}

test('company settings page renders without error', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->get(route('settings.company.edit'));

    $response->assertOk();
    $response->assertSee('name="invoice_prefix"', false);
    $response->assertSee('name="currency"', false);
    $response->assertSee('name="timezone"', false);
});

test('updating company settings with all required fields actually persists', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->put(
        route('settings.company.update'),
        companySettingsPayload(['company_name' => 'Brand New Name'])
    );

    $response->assertRedirect(route('settings.company.edit'));
    $response->assertSessionHasNoErrors();

    $setting = CompanySetting::current()->fresh();

    expect($setting->company_name)->toBe('Brand New Name')
        ->and($setting->invoice_prefix)->toBe('INV')
        ->and($setting->currency)->toBe('USD')
        ->and($setting->telegram)->toBe('@myshop');
});

test('omitting required invoice/currency fields fails validation and does not save', function () {
    $user = User::factory()->admin()->create();

    $response = $this->actingAs($user)->from(route('settings.company.edit'))->put(
        route('settings.company.update'),
        ['company_name' => 'Should Not Save']
    );

    $response->assertRedirect(route('settings.company.edit'));
    $response->assertSessionHasErrors([
        'invoice_prefix', 'purchase_prefix', 'quotation_prefix',
        'currency', 'currency_symbol', 'timezone',
    ]);

    expect(CompanySetting::current()->fresh()->company_name)->not->toBe('Should Not Save');
});

test('the settings page displays validation errors when they exist', function () {
    $user = User::factory()->admin()->create();
    $this->actingAs($user);

    $errors = new ViewErrorBag;
    $errors = $errors->put('default', new MessageBag([
        'invoice_prefix' => ['The invoice prefix field is required.'],
    ]));

    View::share('errors', $errors);

    $html = view('settings.company', ['setting' => CompanySetting::current()])->render();

    expect($html)->toContain('Please fix the following errors')
        ->toContain('The invoice prefix field is required.');
});

test('uploading a logo actually stores and persists the file', function () {
    Storage::fake('public');

    $user = User::factory()->admin()->create();
    $logo = UploadedFile::fake()->image('logo.png');

    $response = $this->actingAs($user)->put(
        route('settings.company.update'),
        companySettingsPayload(['logo' => $logo])
    );

    $response->assertSessionHasNoErrors();

    $setting = CompanySetting::current()->fresh();

    expect($setting->logo)->not->toBeNull();
    Storage::disk('public')->assertExists($setting->logo);
});

test('unchecking the active checkbox actually deactivates the company profile', function () {
    $user = User::factory()->admin()->create();

    CompanySetting::current()->update(['is_active' => true]);

    $payload = companySettingsPayload();
    unset($payload['is_active']); // simulates an unchecked checkbox (browser sends nothing)
    $payload['is_active'] = '0'; // the hidden fallback input's value

    $this->actingAs($user)->put(route('settings.company.update'), $payload);

    expect(CompanySetting::current()->fresh()->is_active)->toBeFalse();
});
