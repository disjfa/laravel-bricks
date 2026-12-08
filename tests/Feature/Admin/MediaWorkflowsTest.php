<?php

use App\Jobs\CreateMediaFromWorkflow;
use App\Models\MediaWorkflow;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\RolesSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

beforeEach(function () {
    Storage::fake('public');
    $this->seed(RolesSeeder::class);

    $this->actingAs(User::factory()->admin()->create());
});

function workflowImage(Page $page, int $width = 3000, int $height = 2000, string $name = 'beach.jpg'): Media
{
    return $page->addMedia(UploadedFile::fake()->image($name, $width, $height))->toMediaCollection(Page::MediaCollection);
}

/**
 * The media item a workflow made from the source.
 */
function resultOf(Media $source): Media
{
    return Media::query()->where('custom_properties->'.MediaWorkflow::SourceMediaProperty, $source->id)->sole();
}

/**
 * @return array{0: int, 1: int}
 */
function imageSize(Media $media): array
{
    return array_slice(getimagesize($media->getPath()), 0, 2);
}

it('creates a workflow and opens the editor', function () {
    Livewire::test('pages::admin.media-workflows.index')
        ->set('name', 'Header')
        ->call('createWorkflow')
        ->assertHasNoErrors()
        ->assertRedirect(route('admin.media-workflows.edit', MediaWorkflow::firstWhere('name', 'Header')));
});

it('deletes a workflow', function () {
    $workflow = MediaWorkflow::factory()->create();

    Livewire::test('pages::admin.media-workflows.index')
        ->call('deleteWorkflow', $workflow->id);

    $this->assertModelMissing($workflow);
});

it('saves the steps in order with their settings', function () {
    $workflow = MediaWorkflow::factory()->create();

    Livewire::test('pages::admin.media-workflows.edit', ['workflow' => $workflow])
        ->call('addStep', 'greyscale')
        ->call('addStep', 'crop', 0)
        ->set('steps.0.settings.width', 1200)
        ->set('steps.0.settings.height', 400)
        ->call('save')
        ->assertHasNoErrors();

    expect($workflow->refresh()->steps)->toBe([
        ['type' => 'crop', 'settings' => ['width' => 1200, 'height' => 400]],
        ['type' => 'greyscale', 'settings' => []],
    ]);
});

it('rejects step settings that are not valid', function () {
    $workflow = MediaWorkflow::factory()->create();

    Livewire::test('pages::admin.media-workflows.edit', ['workflow' => $workflow])
        ->call('addStep', 'crop')
        ->set('steps.0.settings.width', 0)
        ->call('save')
        ->assertHasErrors(['steps.0.settings.width']);

    expect($workflow->refresh()->steps)->toBe([]);
});

it('previews the steps on the chosen image with the size of the result', function () {
    $image = workflowImage(Page::factory()->create());

    Livewire::test('pages::admin.media-workflows.edit', ['workflow' => MediaWorkflow::factory()->header()->create()])
        ->assertSet('sourceMediaId', $image->id)
        ->assertSeeText('1980 × 800 · JPG');
});

it('creates a new image next to the original from the steps in the editor', function () {
    $page = Page::factory()->create();
    $source = workflowImage($page);
    $workflow = MediaWorkflow::factory()->header()->create();

    Livewire::test('pages::admin.media-workflows.edit', ['workflow' => $workflow])
        ->call('addStep', 'format')
        ->call('createImage')
        ->assertHasNoErrors();

    $result = resultOf($source);

    expect($result)
        ->model->is($page)->toBeTrue()
        ->collection_name->toBe(Page::MediaCollection)
        ->name->toBe('beach - Header')
        ->extension->toBe('webp')
        ->getCustomProperty(MediaWorkflow::WorkflowProperty)->toBe($workflow->id)
        ->and(imageSize($result))->toBe([1980, 800])
        ->and(imageSize($source->refresh()))->toBe([3000, 2000]);
});

it('runs steps of the same kind one after another', function () {
    $source = workflowImage(Page::factory()->create());
    $workflow = MediaWorkflow::factory()->create(['steps' => [
        ['type' => 'crop', 'settings' => ['width' => 1000, 'height' => 1000]],
        ['type' => 'scale', 'settings' => ['width' => 400, 'height' => null]],
        ['type' => 'crop', 'settings' => ['width' => 400, 'height' => 100]],
    ]]);

    Livewire::test('pages::admin.media.index')
        ->call('runWorkflow', $source->id, $workflow->id);

    expect(imageSize(resultOf($source)))->toBe([400, 100]);
});

it('queues the saved steps when a workflow runs from the media library', function () {
    $source = workflowImage(Page::factory()->create());
    $workflow = MediaWorkflow::factory()->header()->create();
    Queue::fake([CreateMediaFromWorkflow::class]);

    Livewire::test('pages::admin.media.index')
        ->call('runWorkflow', $source->id, $workflow->id);

    Queue::assertPushed(CreateMediaFromWorkflow::class, fn (CreateMediaFromWorkflow $job) => $job->source->is($source)
        && $job->workflow->is($workflow)
        && $job->steps === $workflow->steps);
});

it('does not run a workflow on a file that is not an image', function () {
    $document = Page::factory()->create()
        ->addMedia(UploadedFile::fake()->create('report.pdf', 10, 'application/pdf'))
        ->toMediaCollection(Page::MediaCollection);
    $workflow = MediaWorkflow::factory()->header()->create();
    Queue::fake([CreateMediaFromWorkflow::class]);

    Livewire::test('pages::admin.media.index')
        ->call('runWorkflow', $document->id, $workflow->id)
        ->assertNotFound();

    Queue::assertNotPushed(CreateMediaFromWorkflow::class);
});

it('starts a new workflow from an image in the media library', function () {
    $image = workflowImage(Page::factory()->create());

    Livewire::test('pages::admin.media.index')
        ->call('startWorkflow', $image->id)
        ->assertRedirect(route('admin.media-workflows.edit', ['workflow' => MediaWorkflow::sole(), 'media' => $image->id]));

    expect(MediaWorkflow::sole()->name)->toBe('beach edits');
});

it('shows sliders for brightness and contrast and saves their values', function () {
    $workflow = MediaWorkflow::factory()->create();

    Livewire::test('pages::admin.media-workflows.edit', ['workflow' => $workflow])
        ->call('addStep', 'adjust')
        ->assertSeeHtml('type="range"')
        ->set('steps.0.settings.brightness', 25)
        ->call('save')
        ->assertHasNoErrors();

    expect($workflow->refresh()->steps[0]['settings'])->toBe(['brightness' => 25, 'contrast' => 0]);
});

it('picks the background of a fit step with a color input and only saves hex colors', function () {
    $workflow = MediaWorkflow::factory()->create();

    Livewire::test('pages::admin.media-workflows.edit', ['workflow' => $workflow])
        ->call('addStep', 'fit')
        ->assertSeeHtml('type="color"')
        ->set('steps.0.settings.background', 'red')
        ->call('save')
        ->assertHasErrors(['steps.0.settings.background'])
        ->set('steps.0.settings.background', '#ff0000')
        ->call('save')
        ->assertHasNoErrors();

    expect($workflow->refresh()->steps[0]['settings']['background'])->toBe('#ff0000');
});
