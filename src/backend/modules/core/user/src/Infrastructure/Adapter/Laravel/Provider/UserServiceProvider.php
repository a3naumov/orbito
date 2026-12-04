<?php

declare(strict_types=1);

namespace Orbito\Core\User\Infrastructure\Adapter\Laravel\Provider;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Orbito\Core\User\Application\User\Contract\CompromisedPasswordChecker;
use Orbito\Core\User\Application\User\Contract\PasswordHasher;
use Orbito\Core\User\Application\User\Contract\UserState;
use Orbito\Core\User\Application\User\Password\Rule\NotCompromisedPassword;
use Orbito\Core\User\Domain\User\Password\PasswordPolicy;
use Orbito\Core\User\Domain\User\Password\Rule\ContainsMixedCase;
use Orbito\Core\User\Domain\User\Password\Rule\ContainsNumber;
use Orbito\Core\User\Domain\User\Password\Rule\ContainsSymbol;
use Orbito\Core\User\Domain\User\Password\Rule\MinimumPasswordLength;
use Orbito\Core\User\Domain\User\Password\Rule\RequiredPassword;
use Orbito\Core\User\Domain\User\Repository\UserRepository;
use Orbito\Core\User\Infrastructure\User\Adapter\HaveIBeenPwned\HaveIBeenPwnedPasswordChecker;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\DuplicateUserEmailMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\InvalidPasswordMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\InvalidUserEmailMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\InvalidUserIdentifierMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\UserIdentificationRequiredMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Exception\Mapper\UserNotFoundMapper;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Hashing\BcryptPasswordCompatibility;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Hashing\LaravelPasswordHasher;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Password\PasswordRulesBuilder;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\Persistence\Eloquent\Repository\EloquentUserRepository;
use Orbito\Core\User\Infrastructure\User\Adapter\Laravel\State\RequestUserState;
use Orbito\Shared\ModuleKit\Infrastructure\Adapter\Laravel\Provider\ModuleServiceProvider;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\Contract\ExceptionMapper;
use Orbito\Shared\ModuleKit\Infrastructure\Module\Adapter\Laravel\Exception\ModuleConfigurationException;

final class UserServiceProvider extends ModuleServiceProvider
{
    public array $bindings = [
        CompromisedPasswordChecker::class => HaveIBeenPwnedPasswordChecker::class,
        PasswordHasher::class => LaravelPasswordHasher::class,
        UserRepository::class => EloquentUserRepository::class,
    ];

    protected ?array $configs = ['config/user.php'];

    protected array $scopedBindings = [
        UserState::class => RequestUserState::class,
    ];

    /**
     * @var list<class-string<ExceptionMapper<*>>>
     */
    protected array $exceptionMappers = [
        DuplicateUserEmailMapper::class,
        InvalidPasswordMapper::class,
        InvalidUserEmailMapper::class,
        InvalidUserIdentifierMapper::class,
        UserIdentificationRequiredMapper::class,
        UserNotFoundMapper::class,
    ];

    /**
     * @throws ModuleConfigurationException
     */
    public function register(): void
    {
        parent::register();

        $this->registerPasswordPolicy();
    }

    private function registerPasswordPolicy(): void
    {
        foreach ([
            'required' => RequiredPassword::class,
            'hashing' => BcryptPasswordCompatibility::class,
            'strength' => MinimumPasswordLength::class,
            'mixed_case' => ContainsMixedCase::class,
            'numbers' => ContainsNumber::class,
            'symbols' => ContainsSymbol::class,
            'uncompromised' => NotCompromisedPassword::class,
        ] as $tag => $rule) {
            $this->app->tag($rule, PasswordRulesBuilder::TAG_PREFIX.$tag);
        }

        $this->app->when(MinimumPasswordLength::class)
            ->needs('$length')
            ->give(static fn (Container $container): int => max(
                1,
                $container->make(Repository::class)->integer('user.password.min_length'),
            ));

        $this->app->bind(
            PasswordPolicy::class,
            static fn (Container $container): PasswordPolicy => $container->make(PasswordRulesBuilder::class)->build(),
        );
    }
}
