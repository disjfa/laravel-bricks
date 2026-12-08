<?php

namespace App\Actions\Media;

use App\MediaSteps\MediaStepRegistry;
use App\Models\MediaWorkflow;
use Illuminate\Validation\ValidationException;
use Spatie\Image\Enums\Fit;
use Spatie\Image\Image;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Filesystem;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\MediaLibrary\Support\TemporaryDirectory;
use Spatie\TemporaryDirectory\TemporaryDirectory as BaseTemporaryDirectory;

/**
 * Runs the steps of an image workflow (App\MediaSteps) on an image of the media library: as a preview in the
 * editor, or to add the result as a new media item next to the original. The original is never changed.
 */
class ApplyMediaSteps
{
    /**
     * The image types the image driver can read and write.
     */
    public const array SupportedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    public const int MaxSteps = 30;

    /**
     * The preview is shrunk to this size, so the editor does not receive the full image on every change.
     */
    protected const int PreviewSize = 1200;

    public function __construct(
        protected MediaStepRegistry $registry,
        protected Filesystem $filesystem,
    ) {}

    /**
     * Validates the steps against their types and keeps only their known settings.
     * Errors are keyed like steps.0.settings.width, matching the editor.
     *
     * @param  array<int, array{type: string, settings: array<string, mixed>}>  $steps
     * @return array<int, array{type: string, settings: array<string, mixed>}>
     *
     * @throws ValidationException
     */
    public function validate(array $steps): array
    {
        if (count($steps) > self::MaxSteps) {
            throw ValidationException::withMessages(['steps' => __('A workflow may have at most :max steps.', ['max' => self::MaxSteps])]);
        }

        $errors = [];
        $validated = [];

        foreach (array_values($steps) as $index => $step) {
            $type = $this->registry->find($step['type']);

            if ($type === null) {
                $errors["steps.{$index}.type"] = [__('This step type does not exist.')];

                continue;
            }

            $validator = $type->validator($step['settings']);

            foreach ($validator->errors()->messages() as $setting => $messages) {
                $errors["steps.{$index}.settings.{$setting}"] = $messages;
            }

            if ($validator->errors()->isEmpty()) {
                /** @var array<string, mixed> $validatedSettings */
                $validatedSettings = $validator->validated();
                $validated[] = ['type' => $type->key(), 'settings' => $validatedSettings];
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $validated;
    }

    /**
     * The result shrunk for the editor, with the size and type of the real result.
     *
     * @param  array<int, array{type: string, settings: array<string, mixed>}>  $steps  validated steps
     * @return array{data_uri: string, width: int, height: int, format: string}
     */
    public function preview(Media $source, array $steps): array
    {
        return $this->inTemporaryDirectory(function (BaseTemporaryDirectory $directory) use ($source, $steps) {
            $result = $this->render($source, $steps, $directory);
            $image = $this->load($result);
            $width = $image->getWidth();
            $height = $image->getHeight();
            $format = pathinfo($result, PATHINFO_EXTENSION);

            // PNG and GIF keep their transparency, the rest is shown as a light JPG.
            $previewFormat = in_array($format, ['png', 'gif'], true) ? 'png' : 'jpeg';

            return [
                'data_uri' => $image->fit(Fit::Max, self::PreviewSize, self::PreviewSize)->quality(80)->base64($previewFormat),
                'width' => $width,
                'height' => $height,
                'format' => $format,
            ];
        });
    }

    /**
     * Adds the result to the same model and collection as the original, so it shows up in the same media panel.
     *
     * @param  array<int, array{type: string, settings: array<string, mixed>}>  $steps  validated steps
     */
    public function createMedia(Media $source, array $steps, string $name, ?MediaWorkflow $workflow = null): Media
    {
        return $this->inTemporaryDirectory(function (BaseTemporaryDirectory $directory) use ($source, $steps, $name, $workflow) {
            $result = $this->render($source, $steps, $directory);

            /** @var HasMedia $model */
            $model = $source->model;

            return $model
                ->addMedia($result)
                ->usingName($name)
                ->usingFileName(pathinfo($source->file_name, PATHINFO_FILENAME).'-edited.'.pathinfo($result, PATHINFO_EXTENSION))
                ->withCustomProperties(array_filter([
                    MediaWorkflow::SourceMediaProperty => $source->id,
                    MediaWorkflow::WorkflowProperty => $workflow?->id,
                ]))
                ->toMediaCollection($source->collection_name);
        });
    }

    /**
     * @param  array<int, array{type: string, settings: array<string, mixed>}>  $steps
     * @return string the path of the result in the directory
     */
    protected function render(Media $source, array $steps, BaseTemporaryDirectory $directory): string
    {
        $original = $this->filesystem->copyFromMediaLibrary($source, $directory->path('original.'.$source->extension));

        $format = $this->defaultFormat($source);
        $image = $this->load($original)->format($format);

        foreach ($steps as $step) {
            $manipulations = $this->registry->find($step['type'])->manipulations($step['settings']);
            $manipulations->apply($image);

            // The last format step decides the extension of the result.
            $format = $manipulations->getFirstManipulationArgument('format') ?? $format;
        }

        $result = $directory->path("result.{$format}");
        $image->save($result);

        return $result;
    }

    /**
     * The type of the original when the driver can write it, otherwise JPG.
     */
    protected function defaultFormat(Media $source): string
    {
        $extension = strtolower($source->extension);

        return match ($extension) {
            'jpeg' => 'jpg',
            'jpg', 'png', 'gif', 'webp' => $extension,
            default => 'jpg',
        };
    }

    /**
     * @template TResult
     *
     * @param  callable(BaseTemporaryDirectory): TResult  $callback
     * @return TResult
     */
    protected function inTemporaryDirectory(callable $callback): mixed
    {
        $directory = TemporaryDirectory::create();

        try {
            return $callback($directory);
        } finally {
            $directory->delete();
        }
    }

    /**
     * The image driver of the media library, see GenerateAppIcons::load() for why not Image::load().
     */
    protected function load(string $path): Image
    {
        return Image::useImageDriver(config('media-library.image_driver', 'gd'))->loadFile($path);
    }
}
