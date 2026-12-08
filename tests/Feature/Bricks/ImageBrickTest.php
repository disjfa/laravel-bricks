<?php

use App\Bricks\HeroBrick;
use App\Bricks\ImageBrick;
use App\Models\Brick;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('renders an image brick from a media id with the default header conversion', function () {
    Storage::fake('public');

    $page = Page::factory()->published()->create(['slug' => 'media-image']);
    $media = $page->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection(Page::MediaCollection);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => $media->id, 'alt' => 'A photo', 'caption' => 'Nice'],
    ]);

    $this->get('/media-image')
        ->assertOk()
        ->assertSee('src="'.$media->getUrl('header').'"', false)
        ->assertSee('alt="A photo"', false)
        ->assertSee('Nice');
});

it('renders an image brick with its selected conversion', function () {
    Storage::fake('public');

    $page = Page::factory()->published()->create(['slug' => 'image-conversion']);
    $media = $page->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection(Page::MediaCollection);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => $media->id, 'image_conversion' => 'square', 'alt' => 'A photo'],
    ]);

    $this->get('/image-conversion')
        ->assertOk()
        ->assertSee('src="'.$media->getUrl('square').'"', false)
        ->assertSee('alt="A photo"', false);
});

it('renders the original image when the full option is selected', function () {
    Storage::fake('public');

    $page = Page::factory()->published()->create(['slug' => 'full-image']);
    $media = $page->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection(Page::MediaCollection);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => $media->id, 'image_conversion' => 'full', 'alt' => 'A photo'],
    ]);

    $this->get('/full-image')
        ->assertOk()
        ->assertSee('src="'.$media->getUrl().'"', false)
        ->assertSee('alt="A photo"', false);
});

it('falls back to the original image until the selected conversion is generated', function () {
    Storage::fake('public');

    $page = Page::factory()->published()->create(['slug' => 'pending-image-conversion']);
    $media = $page->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection(Page::MediaCollection);
    $media->markAsConversionNotGenerated('square');
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => $media->id, 'image_conversion' => 'square'],
    ]);

    $this->get('/pending-image-conversion')
        ->assertOk()
        ->assertSee('src="'.$media->getUrl().'"', false);
});

it('renders a legacy image url in a brick', function () {
    $page = Page::factory()->published()->create(['slug' => 'legacy-image']);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => 'https://example.com/old.jpg', 'alt' => 'Old'],
    ]);

    $this->get('/legacy-image')
        ->assertOk()
        ->assertSee('src="https://example.com/old.jpg"', false);
});

it('defaults image conversions to header for existing and new blocks', function () {
    $this->seed(RolesSeeder::class);

    $page = Page::factory()->create();
    $selectedMedia = $page->addMedia(UploadedFile::fake()->image('selected.jpg'))->toMediaCollection(Page::MediaCollection);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'hero',
        'data' => ['title' => 'Existing hero', 'image_url' => '/storage/hero.jpg'],
        'position' => 0,
    ]);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => '/storage/image.jpg'],
        'position' => 1,
    ]);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test('pages::admin.pages.edit', ['page' => $page])
        ->assertSet('bricks.0.data.image_conversion', 'header')
        ->assertSet('bricks.1.data.image_conversion', 'header')
        ->call('addBrick', 'hero')
        ->assertSet('bricks.2.data.image_conversion', 'header')
        ->call('addBrick', 'image')
        ->assertSet('bricks.3.data.image_conversion', 'header')
        ->assertDontSee('Image size')
        ->set('bricks.2.data.image_url', $selectedMedia->id)
        ->set('bricks.3.data.url', $selectedMedia->id)
        ->assertSee('Image size')
        ->assertSee('Header')
        ->assertSee('Square')
        ->assertSee('Thumbnail')
        ->assertSee('Full')
        ->set('bricks.2.data.title', 'New hero')
        ->set('bricks.2.data.image_url', 'https://example.com/hero.jpg')
        ->set('bricks.3.data.url', 'https://example.com/image.jpg')
        ->set('bricks.3.data.image_conversion', 'full')
        ->call('save')
        ->assertHasNoErrors();

    $savedConversions = $page->fresh()->bricks()
        ->orderBy('position')
        ->get()
        ->map(fn (Brick $brick) => $brick->data['image_conversion'])
        ->all();

    expect($savedConversions)->toBe(['header', 'header', 'header', 'full']);

    $unknownMedia = Page::factory()->create()
        ->addMedia(UploadedFile::fake()->image('unknown.jpg'))
        ->toMediaCollection(Page::MediaCollection);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test('pages::admin.pages.edit', ['page' => $page])
        ->set('bricks.2.data.image_url', 'https://example.com/external.jpg')
        ->set('bricks.3.data.url', $unknownMedia->id)
        ->assertDontSee('Image size');
});

it('shows image conversion options only for a loaded media item', function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);

    $page = Page::factory()->create();
    $image = $page->addMedia(UploadedFile::fake()->image('selected.jpg'))->toMediaCollection(Page::MediaCollection);

    Livewire::actingAs(User::factory()->admin()->create())
        ->test('pages::admin.pages.edit', ['page' => $page])
        ->call('addBrick', 'hero')
        ->call('addBrick', 'image')
        ->assertDontSee('Image size')
        ->set('bricks.0.data.image_url', $image->id)
        ->set('bricks.1.data.url', $image->id)
        ->assertSee('Image size')
        ->assertSee('Header')
        ->assertSee('Square')
        ->assertSee('Thumbnail')
        ->assertSee('Full')
        ->assertSee('data-test="media-control-row"', false)
        ->assertSee('data-test="media-selected-image"', false)
        ->assertSee('data-test="media-control-actions"', false)
        ->assertSee('data-test="media-size-control"', false)
        ->assertSeeInOrder([
            'selected',
            'Image size',
            'Choose from media',
            'Upload image',
            'Remove image',
        ], false)
        ->assertSee('data-flux-select-native', false)
        ->assertSee('wire:model.live="bricks.0.data.image_conversion"', false)
        ->assertDontSee('data-native=', false)
        ->assertSet('bricks.0.data.image_conversion', 'header')
        ->assertSet('bricks.1.data.image_conversion', 'header');
});

it('gives image controls a single full-width field row in both bricks', function () {
    foreach ([
        [new HeroBrick, 'image_url'],
        [new ImageBrick, 'url'],
    ] as [$brick, $imageField]) {
        $fields = collect($brick->fields())->keyBy('name');

        expect($fields[$imageField]->isHalfWidth())->toBeFalse();
        expect($fields['image_conversion']->isHalfWidth())->toBeFalse();
    }
});

it('uploads an image into the brick and stores its media id', function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);

    $page = Page::factory()->create();

    $component = Livewire::actingAs(User::factory()->admin()->create())
        ->test('pages::admin.pages.edit', ['page' => $page])
        ->call('addBrick', 'image')
        ->set('brickImageUploadPath', 'bricks.0.data.url')
        ->set('brickImageUpload', UploadedFile::fake()->image('uploaded.jpg'))
        ->call('attachBrickImage')
        ->assertHasNoErrors()
        ->set('bricks.0.data.alt', 'Uploaded')
        ->call('save')
        ->assertHasNoErrors();

    $media = $page->fresh()->getMedia(Page::MediaCollection)->sole();
    expect($page->fresh()->bricks()->sole()->data['url'])->toBe($media->id);
    expect($page->fresh()->bricks()->sole()->data['alt'])->toBe('Uploaded');
});
