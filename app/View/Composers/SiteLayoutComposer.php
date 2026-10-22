<?php

namespace App\View\Composers;

use App\Models\Setting;
use Illuminate\View\View;

/**
 * Shares the data every public page needs in its header, menu and footer.
 */
class SiteLayoutComposer
{
    public function compose(View $view): void
    {
        $home = route('home');

        $view->with([
            'navigation' => [
                ['label' => __('Home'), 'url' => $home],
                ['label' => __('About'), 'url' => "{$home}#about"],
                ['label' => __('Solutions'), 'url' => "{$home}#solutions"],
                ['label' => __('Certificates'), 'url' => "{$home}#certificates"],
                ['label' => __('News'), 'url' => "{$home}#news"],
                ['label' => __('Contact'), 'url' => "{$home}#contact"],
            ],
            'menuNavigation' => [
                ['label' => __('Home'), 'url' => $home],
                ['label' => __('About'), 'url' => "{$home}#about"],
                ['label' => __('Solutions'), 'url' => "{$home}#solutions"],
                ['label' => __('Careers'), 'url' => "{$home}#contact"],
                ['label' => __('Insights'), 'url' => "{$home}#news"],
                ['label' => __('Contacts'), 'url' => "{$home}#contact"],
            ],
            'contacts' => Setting::group('contacts'),
            'company' => Setting::localizedGroup('company'),
            'footerContent' => Setting::localizedGroup('footer'),
            'locales' => config('app.supported_locales'),
        ]);
    }
}
