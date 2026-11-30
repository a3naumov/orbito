<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $name
 */
final class ProjectModel extends Model
{
    use SoftDeletes;

    protected $table = 'projects';

    protected $keyType = 'string';

    public $incrementing = false;
}
