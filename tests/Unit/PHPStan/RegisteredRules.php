<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Tests\Unit\PHPStan;

use PHPStan\DependencyInjection\Container;

final class RegisteredRules
{
    /**
     * @param class-string $class
     *
     * @return list<object> the rules of the class registered in the container
     */
    public static function of(Container $container, string $class): array
    {
        return array_values(array_filter(
            $container->getServicesByTag('phpstan.rules.rule'),
            static fn (mixed $rule): bool => $rule instanceof $class,
        ));
    }
}
