<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * robots.txt: keeps crawlers out of the admin panel and points them to the sitemap.
 */
class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n")->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
