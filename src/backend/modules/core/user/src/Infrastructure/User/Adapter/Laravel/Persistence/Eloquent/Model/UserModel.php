<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Model;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property string $id
 * @property string $email
 * @property string $password
 */
final class UserModel extends Model
{
    use SoftDeletes;

    protected $table = 'users';

    protected $fillable = [
        'email',
    ];

    protected $hidden = [
        'password',
    ];

    protected $keyType = 'string';

    public $incrementing = false;
}
