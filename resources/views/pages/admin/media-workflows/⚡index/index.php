<?php

use App\MediaSteps\MediaStepRegistry;
use App\Models\MediaWorkflow;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::admin'), Title('Image workflows')] class extends Component
{
    public string $name = '';

    public function createWorkflow(): void
    {
        $this->authorize('create', MediaWorkflow::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $workflow = MediaWorkflow::query()->create([...$validated, 'steps' => []]);

        $this->redirectRoute('admin.media-workflows.edit', ['workflow' => $workflow], navigate: true);
    }

    public function deleteWorkflow(int $workflowId): void
    {
        $workflow = MediaWorkflow::query()->findOrFail($workflowId);

        $this->authorize('delete', $workflow);

        $workflow->delete();

        Flux::modal("delete-workflow-{$workflowId}")->close();

        Flux::toast(variant: 'success', text: __('Workflow deleted.'));
    }

    /**
     * @return Collection<int, MediaWorkflow>
     */
    #[Computed]
    public function workflows(): Collection
    {
        $this->authorize('viewAny', MediaWorkflow::class);

        return MediaWorkflow::query()->orderBy('name')->get();
    }

    #[Computed]
    public function stepRegistry(): MediaStepRegistry
    {
        return app(MediaStepRegistry::class);
    }
};
