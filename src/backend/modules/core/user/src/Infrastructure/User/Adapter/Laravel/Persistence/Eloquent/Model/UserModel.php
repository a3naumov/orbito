<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Model;

use Illuminate\Database\Eloquent\Model;

/**
 * @property string      $id
 * @property string      $email
 * @property string|null $first_name
 * @property string|null $last_name
 * @property string      $password
 */
final class UserModel extends Model
{
    protected $table = 'users';

    protected $fillable = [
        'email',
        'first_name',
        'last_name',
    ];

    protected $hidden = [
        'password',
    ];

    protected $keyType = 'string';

    public $incrementing = false;
}
