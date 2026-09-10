<?php

use App\Enums\TaxInclusion;
use App\Models\Landlord;
use App\Support\InvoiceTax;
use Tests\TestCase;

uses(TestCase::class);

test('excluded tax is added onto the exclusive amount', function () {
    $landlord = new Landlord([
        'charge_tax' => true,
        'tax_type' => 'VAT',
        'tax_percentage' => '15.00',
        'tax_inclusion' => TaxInclusion::Excluded,
    ]);

    $tax = InvoiceTax::forLandlord($landlord, 10000);

    expect($tax->charged)->toBeTrue()
        ->and($tax->taxAmount)->toBe(1500.0)
        ->and($tax->addedToTotal())->toBe(1500.0)
        ->and($tax->subtotal(11500))->toBe(10000.0)
        ->and($tax->lineLabel())->toBe('VAT @ 15%');
});

test('included tax is extracted from the inclusive amount', function () {
    $landlord = new Landlord([
        'charge_tax' => true,
        'tax_type' => 'VAT',
        'tax_percentage' => '15.00',
        'tax_inclusion' => TaxInclusion::Included,
    ]);

    $tax = InvoiceTax::forLandlord($landlord, 11500);

    expect($tax->charged)->toBeTrue()
        ->and($tax->taxAmount)->toBe(1500.0)
        ->and($tax->addedToTotal())->toBe(0.0)
        ->and($tax->subtotal(11500))->toBe(10000.0)
        ->and($tax->lineLabel())->toBe('VAT @ 15% included');
});

test('tax is omitted when the landlord does not charge tax', function () {
    $landlord = new Landlord([
        'charge_tax' => false,
        'tax_type' => 'VAT',
        'tax_percentage' => '15.00',
        'tax_inclusion' => TaxInclusion::Excluded,
    ]);

    $tax = InvoiceTax::forLandlord($landlord, 10000);

    expect($tax->charged)->toBeFalse()
        ->and($tax->taxAmount)->toBe(0.0)
        ->and($tax->addedToTotal())->toBe(0.0);
});
