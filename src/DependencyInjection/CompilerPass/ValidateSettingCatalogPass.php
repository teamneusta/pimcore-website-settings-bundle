<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\DependencyInjection\CompilerPass;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\InvalidSettingCatalog;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\SettingCatalog;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Validates the configured enums of website settings, so errors show up when the container is built.
 *
 * @internal
 */
final class ValidateSettingCatalogPass implements CompilerPassInterface
{
    public const string ENVIRONMENTS_PARAMETER = '.neusta_pimcore_website_settings.environments';

    #[\Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('neusta_pimcore_website_settings.catalog')) {
            return;
        }

        $enums = self::stringList($container->getDefinition('neusta_pimcore_website_settings.catalog')->getArgument('$enums'));
        $environments = $container->hasParameter(self::ENVIRONMENTS_PARAMETER)
            ? self::stringList($container->getParameter(self::ENVIRONMENTS_PARAMETER))
            : [];

        $kernelEnvironment = $container->hasParameter('kernel.environment') ? $container->getParameter('kernel.environment') : null;
        if ([] !== $environments && \is_string($kernelEnvironment) && !\in_array($kernelEnvironment, $environments, true)) {
            throw InvalidSettingCatalog::unknownKernelEnvironment($kernelEnvironment, $environments);
        }

        // rebuild the container when an enum changes, to validate it again
        foreach ($enums as $enum) {
            if ($file = $container->getReflectionClass($enum, false)?->getFileName()) {
                $container->addResource(new FileResource($file));
            }
        }

        foreach ((new SettingCatalog($enums))->all() as $setting) {
            try {
                $metadata = $setting->metadata();

                // also the attributes of the project, to report their errors when the container is built
                foreach ((new \ReflectionEnumBackedCase($setting::class, $setting->name))->getAttributes() as $attribute) {
                    $attribute->newInstance();
                }
            } catch (\Throwable $e) {
                throw InvalidSettingCatalog::invalidMetadata($setting, $e);
            }

            if ([] !== $environments && [] !== $unknown = array_values(array_diff($metadata->environments, $environments))) {
                throw InvalidSettingCatalog::unknownEnvironments($setting, $unknown, $environments);
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function stringList(mixed $value): array
    {
        if (!\is_array($value)) {
            throw new \LogicException('Expected a list of strings.');
        }

        $strings = [];
        foreach ($value as $item) {
            $strings[] = \is_string($item) ? $item : throw new \LogicException('Expected a list of strings.');
        }

        return $strings;
    }
}
