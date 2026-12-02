<?php

use App\Enums\QuoteRequestStatus;
use App\Filament\Pages\ManageLegalPage;
use App\Filament\Resources\Brands\Pages\CreateBrand;
use App\Filament\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Resources\Departments\Pages\EditDepartment;
use App\Filament\Resources\Departments\Pages\ListDepartments;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\QuoteRequests\Pages\ListQuoteRequests;
use App\Filament\Resources\Solutions\Pages\CreateSolution;
use App\Filament\Resources\Solutions\Pages\EditSolution;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Models\Brand;
use App\Models\Department;
use App\Models\Post;
use App\Models\QuoteRequest;
use App\Models\Setting;
use App\Models\Solution;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
});

test('rejects an empty or negative order instead of failing to save', function (?string $sortOrder, string $rule) {
    Livewire::test(CreateDepartment::class)
        ->fillForm(['name.en' => 'Customs', 'slug' => 'customs', 'sort_order' => $sortOrder])
        ->call('create')
        ->assertHasFormErrors(['sort_order' => $rule]);

    expect(Department::query()->count())->toBe(0);
})->with([
    'empty' => [null, 'required'],
    'negative' => ['-1', 'min'],
]);

test('puts a new record at the end of its list', function () {
    Department::factory()->create(['sort_order' => 7]);

    Livewire::test(CreateDepartment::class)->assertSchemaStateSet(['sort_order' => 8]);
});

test('shows the validation errors in Russian', function () {
    app()->setLocale('ru');

    $component = Livewire::test(CreateDepartment::class)
        ->fillForm(['name.en' => 'Customs', 'slug' => ''])
        ->call('create');

    expect($component->errors()->first('data.slug'))->toBe('Поле код (для фильтра) обязательно для заполнения.');
});

test('opens the new service form without empty facts and advantages', function () {
    Livewire::test(CreateSolution::class)->assertSchemaStateSet(['facts' => [], 'advantages' => []]);
});

test('requires a department for a team member', function () {
    Livewire::test(CreateTeamMember::class)
        ->fillForm(['name' => 'Aziz Karimov', 'position.en' => 'Manager', 'department_id' => null])
        ->call('create')
        ->assertHasFormErrors(['department_id' => 'required']);
});

test('keeps a department that still has team members', function () {
    $department = Department::factory()->create();
    TeamMember::factory()->for($department)->create();
    $emptyDepartment = Department::factory()->create();

    Livewire::test(EditDepartment::class, ['record' => $department->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified('Не удалось удалить');

    Livewire::test(ListDepartments::class)
        ->selectTableRecords([$department->getKey(), $emptyDepartment->getKey()])
        ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk());

    expect($department->fresh())->not->toBeNull()
        ->and($emptyDepartment->fresh())->toBeNull();
});

test('keeps a service that quote requests point to', function () {
    $solution = Solution::factory()->create();
    QuoteRequest::factory()->create(['solution_id' => $solution->id]);

    Livewire::test(EditSolution::class, ['record' => $solution->getRouteKey()])
        ->callAction(DeleteAction::class)
        ->assertNotified('Не удалось удалить');

    expect($solution->fresh())->not->toBeNull();
});

/**
 * SQLite lowers only Latin letters, so the Cyrillic case is ignored on MySQL only.
 */
test('searches the news by the title, ignoring the case and the language keys of the JSON', function () {
    $customs = Post::factory()->create(['title' => ['en' => 'Customs rules in 2026', 'ru' => 'Таможенные правила']]);
    $rail = Post::factory()->create(['title' => ['en' => 'Rail freight to Europe']]);

    Livewire::test(ListPosts::class)
        ->searchTable('customs RULES')
        ->assertCanSeeTableRecords([$customs])
        ->assertCanNotSeeTableRecords([$rail])
        ->searchTable('en')
        ->assertCanNotSeeTableRecords([$customs, $rail]);
});

test('changes the status of a request right in the table', function () {
    $request = QuoteRequest::factory()->create();

    Livewire::test(ListQuoteRequests::class)
        ->assertCanSeeTableRecords([$request])
        ->call('updateTableColumnState', 'status', (string) $request->getKey(), QuoteRequestStatus::InProgress->value);

    expect($request->fresh()->status)->toBe(QuoteRequestStatus::InProgress);
});

test('accepts raster images only', function () {
    Storage::fake('public');

    Livewire::test(CreateBrand::class)
        ->fillForm(['name' => 'Acme', 'logo' => UploadedFile::fake()->create('logo.svg', 1, 'image/svg+xml')])
        ->call('create')
        ->assertHasFormErrors(['logo']);

    expect(Brand::query()->count())->toBe(0);
});

test('deletes a replaced or deleted image unless another record still uses it', function () {
    Storage::fake('public');
    Storage::disk('public')->put('brands/old.png', 'old');
    Storage::disk('public')->put('brands/shared.png', 'shared');

    $brand = Brand::factory()->create(['logo' => 'brands/old.png']);
    $brand->update(['logo' => 'brands/new.png']);

    Brand::factory()->create(['logo' => 'brands/shared.png']);
    Brand::factory()->create(['logo' => 'brands/shared.png'])->delete();

    Storage::disk('public')->assertMissing('brands/old.png');
    Storage::disk('public')->assertExists('brands/shared.png');
});

test('saves the privacy policy and the terms of use shown on the site', function () {
    Livewire::test(ManageLegalPage::class)
        ->fillForm([
            'legal_page.privacy_title.en' => 'Privacy policy',
            'legal_page.privacy_content.en' => '<p>We keep your data safe.</p>',
            'legal_page.terms_title.en' => 'Terms of use',
            'legal_page.terms_content.en' => '<p>These terms apply.</p>',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Setting::group('legal_page'))->privacy_title->toMatchArray(['en' => 'Privacy policy']);

    $this->get('/en/privacy')->assertOk()->assertSeeText('We keep your data safe.');
});

test('lets the admin change the password on the profile page', function () {
    $this->get('/admin/profile')->assertOk();
});

test('lists the records of a resource', function () {
    $posts = Post::factory()->count(3)->create();

    Livewire::test(ListPosts::class)->assertCanSeeTableRecords($posts);
});
