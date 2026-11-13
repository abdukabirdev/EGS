<?php

namespace App\View\Composers;

use App\Models\Setting;
use App\Support\Localization;
use Illuminate\View\View;

/**
 * Shares the data every public page needs in its header, menu and footer.
 */
class SiteLayoutComposer
{
    public function compose(View $view): void
    {
        $vacanciesUrl = Setting::vacanciesUrl();

        $menuNavigation = array_map(fn (array $item, string $note): array => [...$item, 'note' => $note, 'external' => false], $this->links([
            'home' => __('Home'),
            'about' => __('About'),
            'solutions.index' => __('Solutions'),
            'vacancies' => __('Careers'),
            'news.index' => __('News'),
            'contacts' => __('Contacts'),
        ]), [__('Overview'), __('Company'), __('Services'), __('Open roles'), __('Journal'), __('Get in touch')]);

        array_splice($menuNavigation, 4, 0, [[
            'label' => __('Vacancies'),
            'url' => $vacanciesUrl,
            'current' => false,
            'note' => (string) parse_url($vacanciesUrl, PHP_URL_HOST),
            'external' => true,
        ]]);

        $view->with([
            'navigation' => $this->links([
                'home' => __('Home'),
                'about' => __('About'),
                'solutions.index' => __('Solutions'),
                'certificates' => __('Certificates'),
                'news.index' => __('News'),
                'contacts' => __('Contact'),
            ]),
            'menuNavigation' => $menuNavigation,
            'vacanciesUrl' => $vacanciesUrl,
            'contacts' => Setting::group('contacts'),
            'company' => Setting::localizedGroup('company'),
            'footerContent' => Setting::localizedGroup('footer'),
            'locales' => config('app.supported_locales'),
        ]);
    }

    /**
     * Build navigation items from route names; an item is current when its page or one of its sub-pages is open.
     *
     * @param  array<string, string>  $labels
     * @return list<array{label: string, url: string, current: bool}>
     */
    protected function links(array $labels): array
    {
        return array_map(fn (string $route, string $label): array => [
            'label' => $label,
            'url' => localized_route($route),
            'current' => request()->routeIs(...array_map(Localization::routeName(...), [$route, str_replace('.index', '.*', $route)])),
        ], array_keys($labels), $labels);
    }
}
