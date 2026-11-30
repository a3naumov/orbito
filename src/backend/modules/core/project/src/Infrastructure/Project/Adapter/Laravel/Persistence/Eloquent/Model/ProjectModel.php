<?php

declare(strict_types=1);

namespace Orbito\Core\Project\Infrastructure\Project\Adapter\Laravel\Persistence\Eloquent\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $name
 * @property string $user_id
 */
final class ProjectModel extends Model
{
    use SoftDeletes;

    protected $table = 'projects';

    protected $fillable = [
        'name',
        'user_id',
    ];

    protected $keyType = 'string';

    public $incrementing = false;
}
