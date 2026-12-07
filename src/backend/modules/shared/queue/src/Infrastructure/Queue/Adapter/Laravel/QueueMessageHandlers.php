<?php

declare(strict_types=1);

namespace Orbito\Shared\Queue\Infrastructure\Queue\Adapter\Laravel;

use Illuminate\Contracts\Container\Container;
use Orbito\Shared\Queue\Application\Queue\Attribute\AsQueueMessageHandler;
use Orbito\Shared\Queue\Application\Queue\Contract\QueueMessage;
use Symfony\Component\Finder\Finder;

/**
 * @phpstan-type RegisteredHandler array{class: class-string, method: \ReflectionMethod, options: AsQueueMessageHandler}
 */
final class QueueMessageHandlers
{
    /**
     * @var array<class-string<QueueMessage>, RegisteredHandler>
     */
    private array $handlers = [];

    /**
     * @throws \LogicException
     * @throws \ReflectionException
     */
    public function discover(string $directory, string $namespace): void
    {
        foreach (Finder::create()->files()->in($directory)->name('*Handler.php')->sortByName() as $file) {
            $relativeClass = substr($file->getRelativePathname(), 0, -4);
            $class = $namespace.'\\'.str_replace(\DIRECTORY_SEPARATOR, '\\', $relativeClass);

            if (!class_exists($class)) {
                continue;
            }

            $handler = new \ReflectionClass($class);
            $attributes = $handler->getAttributes(AsQueueMessageHandler::class);

            if ([] !== $attributes) {
                $this->register(handler: $handler, options: $attributes[0]->newInstance());
            }
        }
    }

    /**
     * @throws \LogicException
     */
    public function optionsFor(QueueMessage $message): AsQueueMessageHandler
    {
        return $this->find(message: $message)['options'];
    }

    /**
     * @throws \Throwable
     */
    public function handle(QueueMessage $message, Container $container): void
    {
        $handler = $this->find(message: $message);
        $handler['method']->invoke($container->make($handler['class']), $message);
    }

    /**
     * @param \ReflectionClass<object> $handler
     *
     * @throws \LogicException
     * @throws \ReflectionException
     */
    private function register(\ReflectionClass $handler, AsQueueMessageHandler $options): void
    {
        $name = $handler->getName();

        if (!$handler->isInstantiable() || !$handler->hasMethod('handle')) {
            throw new \LogicException('Queue message handler '.$name.' must be a concrete class with a handle() method.');
        }

        $method = $handler->getMethod('handle');
        $parameters = $method->getParameters();
        $parameter = $parameters[0] ?? null;
        $type = $parameter?->getType();
        $return = $method->getReturnType();

        if (!$method->isPublic() || $method->isStatic() || 1 !== count($parameters)
            || null === $parameter || $parameter->isPassedByReference() || $parameter->isVariadic()
            || !$type instanceof \ReflectionNamedType || $type->allowsNull()
            || !$return instanceof \ReflectionNamedType || 'void' !== $return->getName()) {
            throw new \LogicException('Queue message handler '.$name.' must have a public handle(QueueMessage $message): void method.');
        }

        $message = $type->getName();

        if (!class_exists($message) || !is_a($message, QueueMessage::class, true) || new \ReflectionClass($message)->isAbstract()) {
            throw new \LogicException('Queue message handler '.$name.' must accept a concrete QueueMessage class.');
        }

        if (isset($this->handlers[$message])) {
            throw new \LogicException('Multiple queue handlers registered for '.$message.': '.$this->handlers[$message]['class'].' and '.$name.'.');
        }

        if ('' === trim($options->queue) || $options->tries < 1 || $options->timeout < 1
            || array_any($options->backoff, static fn (int $delay): bool => $delay < 0)) {
            throw new \LogicException('Invalid delivery settings for queue message handler '.$name.'.');
        }

        $this->handlers[$message] = ['class' => $name, 'method' => $method, 'options' => $options];
    }

    /**
     * @return RegisteredHandler
     *
     * @throws \LogicException
     */
    private function find(QueueMessage $message): array
    {
        return $this->handlers[$message::class] ?? throw new \LogicException('No queue handler registered for '.$message::class.'.');
    }
}
