<?php

use App\Support\VideoEmbed;

test('turns the YouTube links an admin may paste into the privacy-enhanced player', function (string $link) {
    expect(VideoEmbed::youtube($link))->toBe('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ?autoplay=1&rel=0');
})->with([
    'watch' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
    'watch with other parameters' => 'https://www.youtube.com/watch?feature=share&v=dQw4w9WgXcQ&t=42',
    'short link' => 'https://youtu.be/dQw4w9WgXcQ?si=abc',
    'shorts' => 'https://www.youtube.com/shorts/dQw4w9WgXcQ',
    'live' => 'https://www.youtube.com/live/dQw4w9WgXcQ',
    'embed' => 'https://www.youtube.com/embed/dQw4w9WgXcQ',
    'privacy-enhanced embed' => 'https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ',
    'old player' => 'https://www.youtube.com/v/dQw4w9WgXcQ',
]);

test('leaves other links to be opened as they are', function (?string $link) {
    expect(VideoEmbed::youtube($link))->toBeNull();
})->with([
    'empty' => null,
    'Vimeo' => 'https://vimeo.com/123456',
    'an id that is too long' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQX',
]);
