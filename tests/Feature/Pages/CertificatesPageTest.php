<?php

use App\Models\Certificate;

test('shows the active certificates and prepares them for the enlarged view', function () {
    Certificate::factory()->create([
        'title' => ['en' => 'ISO 9001:2015'],
        'description' => ['en' => 'Quality management system'],
        'issuer' => 'Bureau Veritas',
        'image' => 'certificates/iso-9001.svg',
        'file' => 'certificates/iso-9001.pdf',
    ]);
    Certificate::factory()->inactive()->create(['title' => ['en' => 'Expired licence']]);

    $this->get(route('en.certificates'))
        ->assertOk()
        ->assertSeeText('ISO 9001:2015')
        ->assertSeeText('1 document')
        ->assertSee('iso-9001.pdf', false)
        ->assertSee('Quality management system · Bureau Veritas')
        ->assertDontSeeText('Expired licence');
});

test('offers the image for download when no file was uploaded', function () {
    $certificate = Certificate::factory()->create(['image' => 'certificates/fiata.png', 'file' => null]);

    expect($certificate->downloadUrl())->toEndWith('/storage/certificates/fiata.png');
});
