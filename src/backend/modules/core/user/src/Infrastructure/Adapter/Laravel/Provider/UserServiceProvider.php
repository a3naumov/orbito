<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\Adapter\Laravel\Provider;

use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\DuplicateUserEmailMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\InvalidUserEmailMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\InvalidUserIdentifierMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\UserIdentificationRequiredMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\UserNotFoundMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Repository\EloquentUserRepository;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\State\RequestUserState;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;

final class UserServiceProvider extends ModuleServiceProvider
{
    protected ?array $configs = [
        'config/user.php',
    ];

    public array $bindings = [
        UserRepository::class => EloquentUserRepository::class,
    ];

    protected array $scopedBindings = [
        UserState::class => RequestUserState::class,
    ];

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        DuplicateUserEmailMapper::class,
        InvalidUserEmailMapper::class,
        InvalidUserIdentifierMapper::class,
        UserIdentificationRequiredMapper::class,
        UserNotFoundMapper::class,
    ];

    public function register(): void
    {
        parent::register();

        $this->app->when(RequestUserState::class)
            ->needs('$headerName')
            ->giveConfig('user.id_header');
    }
}
