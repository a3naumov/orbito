<?php

declare(strict_types=1);

namespace Orbito\Core\Task\Infrastructure\Task\Adapter\Laravel\Persistence\Eloquent\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string      $id
 * @property string      $title
 * @property string|null $project_id
 */
final class TaskModel extends Model
{
    use SoftDeletes;

    protected $table = 'tasks';

    protected $fillable = [
        'title',
        'project_id',
    ];

    protected $keyType = 'string';

    public $incrementing = false;
}
