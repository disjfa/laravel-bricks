<?php

use App\Actions\Media\ApplyMediaSteps;
use App\Jobs\CreateMediaFromWorkflow;
use App\Livewire\Concerns\QueriesWithQueryBuilder;
use App\Models\MediaWorkflow;
use App\Queries\MediaQuery;
use Flux\Flux;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

new #[Layout('layouts::admin'), Title('Media')] class extends Component
{
    use QueriesWithQueryBuilder;
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    /**
     * One of: all, images, documents.
     */
    #[Url(except: 'all')]
    public string $type = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function deleteMedia(int $mediaId): void
    {
        $media = Media::query()->findOrFail($mediaId);

        $this->authorize('delete', $media);

        $media->delete();

        Flux::toast(variant: 'success', text: __('File deleted.'));
    }

    /**
     * Replays a saved workflow on an image. The result is added next to the original.
     */
    public function runWorkflow(int $mediaId, int $workflowId): void
    {
        $media = $this->workflowImage($mediaId);
        $workflow = MediaWorkflow::query()->findOrFail($workflowId);

        $this->authorize('update', $workflow);

        $steps = app(ApplyMediaSteps::class)->validate($workflow->knownSteps());

        if ($steps === []) {
            Flux::toast(variant: 'warning', text: __('This workflow has no steps yet.'));

            return;
        }

        CreateMediaFromWorkflow::dispatch($media, $steps, $workflow->resultName($media), $workflow);

        Flux::toast(variant: 'success', text: __('The new image is being made. It shows up here next to the original.'));

        unset($this->mediaItems);
    }

    /**
     * Opens the editor on a new, empty workflow with this image as the starting point.
     */
    public function startWorkflow(int $mediaId): void
    {
        $media = $this->workflowImage($mediaId);

        $this->authorize('create', MediaWorkflow::class);

        $workflow = MediaWorkflow::query()->create(['name' => __(':name edits', ['name' => $media->name]), 'steps' => []]);

        $this->redirectRoute('admin.media-workflows.edit', ['workflow' => $workflow, 'media' => $media->id], navigate: true);
    }

    /**
     * The saved workflows for the menu on every image, or null to hide that menu.
     *
     * @return Collection<int, MediaWorkflow>|null
     */
    #[Computed]
    public function workflows(): ?Collection
    {
        if (Gate::denies('viewAny', MediaWorkflow::class)) {
            return null;
        }

        return MediaWorkflow::query()->orderBy('name')->get();
    }

    protected function workflowImage(int $mediaId): Media
    {
        return Media::query()
            ->whereIn('mime_type', ApplyMediaSteps::SupportedMimeTypes)
            ->findOrFail($mediaId);
    }

    /**
     * @return LengthAwarePaginator<int, Media>
     */
    #[Computed]
    public function mediaItems(): LengthAwarePaginator
    {
        $this->authorize('viewAny', Media::class);

        return MediaQuery::for(Media::query()->with('model'), $this->queryRequest(MediaQuery::class, [
            'search' => $this->search,
            'type' => $this->type === 'all' ? null : $this->type,
        ]))->paginate(24);
    }

    #[Computed]
    public function totalSize(): string
    {
        $bytes = (int) Media::query()->sum('size');

        return Number::fileSize($bytes, precision: 1);
    }
};
