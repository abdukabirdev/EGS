<?php

test('remembers the chosen language and redirects back', function () {
    $this->from(route('home'))
        ->get(route('locale.switch', 'uz'))
        ->assertRedirect(route('home'))
        ->assertSessionHas('locale', 'uz');
});

test('returns 404 for an unsupported language', function () {
    $this->get(route('locale.switch', 'de'))
        ->assertNotFound()
        ->assertSessionMissing('locale');
});
