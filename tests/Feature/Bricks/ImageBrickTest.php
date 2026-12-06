<?php

use App\Models\Brick;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('renders an image brick from a media id', function () {
    Storage::fake('public');

    $page = Page::factory()->published()->create(['slug' => 'media-image']);
    $media = $page->addMedia(UploadedFile::fake()->image('photo.jpg'))->toMediaCollection(Page::MediaCollection);
    Brick::factory()->for($page, 'brickable')->create([
        'type' => 'image',
        'data' => ['url' => $media->id, 'alt' => 'A photo', 'caption' => 'Nice'],
    ]);

    $this->get('/media-image')
        ->assertOk()
        ->assertSee('src="'.$media->getUrl().'"', false)
        ->assertSee('alt="A photo"', false)
        ->assertSee('Nice');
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
