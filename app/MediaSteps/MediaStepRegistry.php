<?php

namespace App\MediaSteps;

use App\Registry\TypeRegistry;
use Illuminate\Container\Attributes\Singleton;
use Illuminate\Container\Attributes\Tag;

/**
 * Every image workflow step type in app/MediaSteps, see BrickServiceProvider.
 *
 * @extends TypeRegistry<MediaStepType>
 */
#[Singleton]
class MediaStepRegistry extends TypeRegistry
{
    /**
     * @param  iterable<MediaStepType>  $types
     */
    public function __construct(#[Tag(MediaStepType::class)] iterable $types)
    {
        parent::__construct($types);
    }
}
