<?php

use App\Filament\Pages\ManageContactsPage;
use App\Filament\Pages\ManageLegalPage;
use App\Filament\Resources\Solutions\Pages\EditSolution;
use App\Filament\Resources\Solutions\Pages\ListSolutions;
use App\Filament\Resources\Solutions\SolutionResource;
use App\Filament\Support\ContentReviewStatus;
use App\Models\ContentReview;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
});

function legalSection(string $tab): string
{
    return ContentReviewStatus::tabSection(ManageLegalPage::getSlug(), $tab);
}

test('every tab of a page of texts starts as not checked', function () {
    expect(ManageLegalPage::reviewSections())->toBe([legalSection('Политика конфиденциальности'), legalSection('Условия использования')])
        ->and(ManageLegalPage::getNavigationBadge())->toBe('2')
        ->and(ManageLegalPage::getNavigationBadgeColor())->toBe('danger')
        ->and(ManageLegalPage::getNavigationBadgeTooltip())->toBe('Не проверено: 2 из 2');
});

test('a page without tabs is checked as a whole', function () {
    expect(ManageContactsPage::reviewSections())->toBe([ManageContactsPage::getSlug().'.page'])
        ->and(ManageContactsPage::getNavigationBadge())->toBe('1');
});

test('the ready button of a tab saves the page and turns the tab green', function () {
    $section = legalSection('Политика конфиденциальности');

    Livewire::test(ManageLegalPage::class)
        ->fillForm([
            'legal_page.privacy_title.en' => 'Privacy Policy',
            'legal_page.privacy_content.en' => '<p>Checked text.</p>',
            'legal_page.terms_title.en' => 'Terms of Use',
            'legal_page.terms_content.en' => '<p>Terms.</p>',
        ])
        ->callAction(TestAction::make('review_'.str_replace(['.', '-'], '_', $section))->schemaComponent(ContentReviewStatus::actionsKey($section)))
        ->assertHasNoFormErrors()
        ->assertDispatched('refresh-sidebar');

    expect(ContentReview::isSectionReady($section))->toBeTrue()
        ->and(Setting::group('legal_page')['privacy_title']['en'])->toBe('Privacy Policy')
        ->and(ManageLegalPage::getNavigationBadge())->toBe('1');
});

test('a page turns green in the sidebar when all its tabs are ready', function () {
    ContentReview::markSection(legalSection('Политика конфиденциальности'), true);
    ContentReview::markSection(legalSection('Условия использования'), true);

    expect(ManageLegalPage::getNavigationBadge())->toBe('✓')
        ->and(ManageLegalPage::getNavigationBadgeColor())->toBe('success')
        ->and(ManageLegalPage::getNavigationBadgeTooltip())->toBe('Всё проверено');

    ContentReview::markSection(legalSection('Условия использования'), false);

    expect(ManageLegalPage::getNavigationBadge())->toBe('1');
});

test('a list counts its records nobody has checked yet', function () {
    $solutions = Solution::factory()->count(3)->create();

    expect(SolutionResource::getNavigationBadge())->toBe('3');

    $solutions->each->markReviewed();

    expect(SolutionResource::getNavigationBadge())->toBe('✓')
        ->and(SolutionResource::getNavigationBadgeColor())->toBe('success');
});

test('the ready button of a record form saves the record and marks it as checked, and can put it back in work', function () {
    $solution = Solution::factory()->create();

    Livewire::test(EditSolution::class, ['record' => $solution->getRouteKey()])
        ->fillForm(['title.en' => 'Checked road freight'])
        ->callAction(TestAction::make('toggleContentReview')->schemaComponent('form-actions', schema: 'content'))
        ->assertHasNoFormErrors()
        ->assertDispatched('refresh-sidebar');

    expect($solution->refresh())
        ->isReviewed()->toBeTrue()
        ->translate('title', 'en')->toBe('Checked road freight')
        ->and($solution->contentReview->user_id)->toBe($this->user->id);

    Livewire::test(EditSolution::class, ['record' => $solution->getRouteKey()])
        ->callAction(TestAction::make('toggleContentReview')->schemaComponent('form-actions', schema: 'content'));

    expect($solution->refresh()->isReviewed())->toBeFalse();
});

test('the list shows and filters the checked records', function () {
    $ready = Solution::factory()->create();
    $ready->markReviewed();
    $pending = Solution::factory()->create();

    Livewire::test(ListSolutions::class)
        ->assertCanSeeTableRecords([$ready, $pending])
        ->filterTable('content_review', false)
        ->assertCanSeeTableRecords([$pending])
        ->assertCanNotSeeTableRecords([$ready]);
});

test('deleting a record removes its mark', function () {
    $solution = Solution::factory()->create();
    $solution->markReviewed();

    $solution->delete();

    expect(ContentReview::query()->count())->toBe(0);
});

test('the sidebar shows the badges', function () {
    Solution::factory()->create();

    $this->get(route('filament.admin.pages.manage-legal-page'))
        ->assertOk()
        ->assertSee('Не проверено: 2 из 2')
        ->assertSee('Не проверено: 1 из 1');
});
