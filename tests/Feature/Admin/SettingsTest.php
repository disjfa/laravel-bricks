<?php

use App\Enums\ColorScheme;
use App\Enums\SiteCorners;
use App\Enums\ThemeColor;
use App\Features\Blogs;
use App\Features\Forms;
use App\Features\SiteMenu;
use App\Models\Page;
use App\Models\User;
use App\Settings\SeoSettings;
use App\Settings\SiteSettings;
use App\Settings\ThemeSettings;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Pennant\Feature;
use Livewire\Livewire;

beforeEach(function () {
    $this->seed(RolesSeeder::class);
});

it('is only available to admins', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.settings'))
        ->assertForbidden();
});

describe('as admin', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->admin()->create());
    });

    it('renders the settings page after app icons moved to media conversions', function () {
        $this->get(route('admin.settings'))
            ->assertOk()
            ->assertSee('data-test="app-icon-input"', false);
    });

    it('starts with the default colors and every feature turned on', function () {
        Livewire::test('pages::admin.settings')
            ->assertSet('theme.light.accent', ThemeColor::Accent->default(ColorScheme::Light))
            ->assertSet('theme.dark.background', ThemeColor::Background->default(ColorScheme::Dark))
            ->assertSet('features', ['Blogs' => true, 'Forms' => true, 'SiteMenu' => true]);
    });

    it('saves the theme colors', function () {
        Livewire::test('pages::admin.settings')
            ->set('theme.light.accent', '#1D4ED8')
            ->set('theme.dark.menubar_background', '#000000')
            ->call('save')
            ->assertHasNoErrors();

        expect(app(ThemeSettings::class)->palette())
            ->light->accent->toBe('#1d4ed8')
            ->dark->menubar_background->toBe('#000000');
    });

    it('uses the theme colors in the admin too', function () {
        updateSettings(ThemeSettings::class, ['light' => ['accent' => '#1d4ed8'], 'dark' => ['menubar_background' => '#000000']]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-site-theme', false)
            ->assertSee('data-site-menubar', false)
            ->assertSee('--color-accent: #1d4ed8;', false)
            ->assertSee('--site-menubar-background: #000000;', false);
    });

    it('saves how rounded the corners are, starting at medium', function () {
        Livewire::test('pages::admin.settings')
            ->assertSet('corners', 'medium')
            ->assertSeeHtml('data-flux-radio-group-segmented')
            ->set('corners', 'small')
            ->call('save')
            ->assertHasNoErrors();

        expect(app(ThemeSettings::class)->corners())->toBe(SiteCorners::Small);
    });

    it('rejects unknown corners', function () {
        Livewire::test('pages::admin.settings')
            ->set('corners', 'wobbly')
            ->call('save')
            ->assertHasErrors(['corners']);
    });

    it('scales the radius sizes on the website with the corners', function (string $corners, string $radiusLg) {
        updateSettings(ThemeSettings::class, ['corners' => $corners]);

        $this->get('/')
            ->assertSee('--radius-lg: '.$radiusLg.';', false);
    })->with([
        'none' => ['square', '0rem'],
        'small' => ['small', '0.05rem'],
        'medium' => ['medium', '0.25rem'],
        'large' => ['large', '0.5rem'],
    ]);

    it('rejects a color that is not a hex color', function (string $value) {
        Livewire::test('pages::admin.settings')
            ->set('theme.light.accent', $value)
            ->call('save')
            ->assertHasErrors(['theme.light.accent' => 'Use a hex color like #1d4ed8.']);
    })->with(['red', '#fff', 'red;} body {display:none']);

    it('resets the colors to the defaults', function () {
        Livewire::test('pages::admin.settings')
            ->set('theme.light.accent', '#1d4ed8')
            ->call('resetTheme')
            ->assertSet('theme.light.accent', ThemeColor::Accent->default(ColorScheme::Light));
    });

    it('turns features on and off for the whole site', function () {
        Livewire::test('pages::admin.settings')
            ->set('features.Blogs', false)
            ->set('features.SiteMenu', false)
            ->call('save')
            ->assertHasNoErrors();

        expect(Feature::inactive(Blogs::class))->toBeTrue()
            ->and(Feature::active(Forms::class))->toBeTrue()
            ->and(Feature::inactive(SiteMenu::class))->toBeTrue();

        auth()->logout();

        expect(Feature::inactive(Blogs::class))->toBeTrue();
    });

    it('saves the site title and the default meta title and description', function () {
        Livewire::test('pages::admin.settings')
            ->set('siteTitle', 'Brick Works')
            ->set('metaTitle', 'Brick Works, pages built from bricks')
            ->set('metaDescription', 'We build websites.')
            ->call('save')
            ->assertHasNoErrors();

        Page::factory()->published()->create(['slug' => 'home', 'meta_description' => null]);
        Page::factory()->published()->create(['slug' => 'about', 'title' => 'About', 'meta_description' => 'All about us.']);

        $this->get(route('home'))
            ->assertSeeInOrder(['<title>', 'Brick Works, pages built from bricks', '</title>'], false)
            ->assertSee('<meta name="description" content="We build websites.">', false)
            ->assertSee('Brick Works');

        $this->get('/about')
            ->assertSeeInOrder(['<title>', 'About - Brick Works, pages built from bricks', '</title>'], false)
            ->assertSee('<meta name="description" content="All about us.">', false);
    });

    it('falls back to the app name without a site title', function () {
        Livewire::test('pages::admin.settings')
            ->set('siteTitle', '')
            ->call('save');

        expect(app(SiteSettings::class)->displayTitle())->toBe(config('app.name'))
            ->and(app(SeoSettings::class)->title())->toBe(config('app.name'));
    });

    it('uploads a logo that replaces the default logo', function () {
        Storage::fake('public');

        Livewire::test('pages::admin.settings')
            ->set('logo', UploadedFile::fake()->image('logo.png', 200, 64))
            ->assertHasNoErrors();

        $path = app(SiteSettings::class)->logo;
        Storage::disk('public')->assertExists($path);

        Page::factory()->published()->create(['slug' => 'home']);

        $this->get(route('home'))->assertSee('src="'.Storage::disk('public')->url($path).'"', false);
    });

    it('replaces and removes the logo file', function () {
        Storage::fake('public');

        $component = Livewire::test('pages::admin.settings')
            ->set('logo', UploadedFile::fake()->image('first.png'));
        $firstPath = app(SiteSettings::class)->logo;

        $component->set('logo', UploadedFile::fake()->image('second.png'));
        Storage::disk('public')->assertMissing($firstPath);

        $secondPath = app(SiteSettings::class)->logo;
        $component->call('removeLogo');

        Storage::disk('public')->assertMissing($secondPath);
        expect(app(SiteSettings::class)->logoUrl())->toBeNull();
    });

    it('rejects an svg logo', function () {
        Storage::fake('public');

        Livewire::test('pages::admin.settings')
            ->set('logo', UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml'))
            ->assertHasErrors(['logo']);

        expect(app(SiteSettings::class)->logo)->toBeNull();
    });
});
