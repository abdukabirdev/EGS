<?php

namespace App\Support;

/**
 * Turns a video link entered in the admin panel into an embeddable player URL.
 */
class VideoEmbed
{
    /**
     * The privacy-enhanced YouTube player URL for a youtube.com / youtu.be link, or null for any other link.
     */
    public static function youtube(?string $url): ?string
    {
        if (blank($url)) {
            return null;
        }

        $pattern = '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/|v/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~';

        if (! preg_match($pattern, $url, $matches)) {
            return null;
        }

        return "https://www.youtube-nocookie.com/embed/{$matches[1]}?autoplay=1&rel=0";
    }
}
