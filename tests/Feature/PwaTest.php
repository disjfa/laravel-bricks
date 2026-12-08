<?php

use App\Models\Page;
use App\Models\PwaIcon;
use App\Models\User;
use App\Settings\PwaSettings;
use App\Settings\SiteSettings;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake('public');
});

it('serves a web app manifest with the default icons', function () {
    updateSettings(SiteSettings::class, ['title' => 'Brick Works Website']);

    $this->get(route('manifest'))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/manifest+json')
        ->assertJson([
            'name' => 'Brick Works Website',
            'short_name' => 'Brick Works',
            'start_url' => '/',
            'display' => 'standalone',
            'background_color' => '#ffffff',
            'icons' => [
                ['src' => asset('apple-touch-icon.png'), 'sizes' => '180x180'],
            ],
        ]);
});

it('links the manifest, theme color and apple tags on the website', function () {
    Page::factory()->published()->create(['slug' => 'home']);

    $this->get(route('home'))
        ->assertSee('<link rel="manifest" href="'.route('manifest').'">', false)
        ->assertSee('<meta name="theme-color" media="(prefers-color-scheme: light)"', false)
        ->assertSee('<meta name="apple-mobile-web-app-capable" content="yes">', false)
        ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false);
});

describe('app icon', function () {
    beforeEach(function () {
        $this->seed(RolesSeeder::class);
        $this->actingAs(User::factory()->admin()->create());
    });

    it('creates every icon size from the upload', function () {
        Livewire::test('pages::admin.settings')
            ->set('appIcon', UploadedFile::fake()->image('icon.png', 600, 600))
            ->assertHasNoErrors();

        $icon = PwaIcon::query()->sole();
        $media = $icon->getFirstMedia('icon');

        expect($media)->not->toBeNull();
        foreach (['icon-512', 'icon-192', 'maskable-192', 'apple-touch-icon-180', 'favicon-32'] as $conversion) {
            expect($media->hasGeneratedConversion($conversion))->toBeTrue();
        }

        expect(array_slice(getimagesize($media->getPath('icon-512')), 0, 2))->toBe([512, 512])
            ->and(array_slice(getimagesize($media->getPath('apple-touch-icon-180')), 0, 2))->toBe([180, 180]);

        $manifest = $this->get(route('manifest'))->json();

        expect($manifest['icons'])->toHaveCount(count([48, 72, 96, 128, 144, 152, 192, 256, 384, 512]) + count([192, 512]))
            ->and(collect($manifest['icons'])->firstWhere('purpose', 'maskable'))
            ->toMatchArray(['src' => app(PwaSettings::class)->iconUrl('maskable-192.png'), 'sizes' => '192x192', 'type' => 'image/png']);

        Page::factory()->published()->create(['slug' => 'home']);

        $this->get(route('home'))
            ->assertSee('<link rel="apple-touch-icon" sizes="180x180" href="'.app(PwaSettings::class)->iconUrl('apple-touch-icon-180.png').'">', false)
            ->assertSee('<link rel="icon" type="image/png" sizes="32x32" href="'.app(PwaSettings::class)->iconUrl('favicon-32.png').'">', false);
    });

    it('rejects icons that are too small or svg', function (UploadedFile $file) {
        Livewire::test('pages::admin.settings')
            ->set('appIcon', $file)
            ->assertHasErrors(['appIcon']);

        expect(app(PwaSettings::class)->icon_media_id)->toBeNull();
    })->with([
        'too small' => fn () => UploadedFile::fake()->image('small.png', 256, 256),
        'svg' => fn () => UploadedFile::fake()->create('icon.svg', 10, 'image/svg+xml'),
    ]);

    it('replaces and removes the icons', function () {
        $component = Livewire::test('pages::admin.settings')
            ->set('appIcon', UploadedFile::fake()->image('first.png', 512, 512));
        $firstId = app(PwaSettings::class)->icon_media_id;
        $firstMediaId = PwaIcon::query()->find($firstId)->getFirstMedia('icon')->id;

        $component->set('appIcon', UploadedFile::fake()->image('second.png', 512, 512));

        expect(PwaIcon::query()->count())->toBe(1);
        expect(app(PwaSettings::class)->icon_media_id)->toBe($firstId);
        expect(PwaIcon::query()->find($firstId)->getFirstMedia('icon')->id)->not->toBe($firstMediaId);

        $component->call('removeAppIcon');

        expect(PwaIcon::query()->find($firstId))->toBeNull();
        expect(app(PwaSettings::class)->iconUrl('icon-192.png'))->toBeNull();
        expect(app(PwaSettings::class)->icon_media_id)->toBeNull();
    });

    it('creates the icons again when the background color changes', function () {
        $component = Livewire::test('pages::admin.settings')
            ->set('appIcon', UploadedFile::fake()->image('icon.png', 512, 512));
        $icon = PwaIcon::query()->sole();
        $oldMedia = $icon->getFirstMedia('icon');

        $component->set('theme.light.background', '#000000')->call('save')->assertHasNoErrors();

        $icon->refresh();
        $media = $icon->fresh()->getFirstMedia('icon');
        expect($icon->background_color)->toBe('#000000');
        expect($media->hasGeneratedConversion('maskable-512'))->toBeTrue();
    });

    it('saves the short name and display mode', function () {
        Livewire::test('pages::admin.settings')
            ->set('appShortName', 'Bricks')
            ->set('appDisplay', 'minimal-ui')
            ->call('save')
            ->assertHasNoErrors();

        $this->get(route('manifest'))->assertJson(['short_name' => 'Bricks', 'display' => 'minimal-ui']);
    });

    it('rejects an unknown display mode', function () {
        Livewire::test('pages::admin.settings')
            ->set('appDisplay', 'fullscreen-hack')
            ->call('save')
            ->assertHasErrors(['appDisplay']);
    });
});
