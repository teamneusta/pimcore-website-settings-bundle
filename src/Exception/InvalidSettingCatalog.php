<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Exception;

use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;

/**
 * The configured enums of website settings are invalid; reported when the container is built.
 */
final class InvalidSettingCatalog extends \LogicException implements WebsiteSettingException
{
    private function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }

    public static function notDescribed(string $enum): self
    {
        return new self(\sprintf(
            'The website setting enum "%s" must be an enum implementing "%s".',
            $enum,
            DescribedWebsiteSetting::class,
        ));
    }

    public static function notStringBacked(string $enum): self
    {
        return new self(\sprintf('The website setting enum "%s" must be backed by string.', $enum));
    }

    public static function duplicateName(string $name, DescribedWebsiteSetting $first, DescribedWebsiteSetting $second): self
    {
        return new self(\sprintf(
            'The website setting name "%s" is used by both "%s" and "%s".',
            $name,
            self::case($first),
            self::case($second),
        ));
    }

    public static function invalidMetadata(DescribedWebsiteSetting $setting, \Throwable $previous): self
    {
        return new self(\sprintf('The website setting "%s" is not described correctly: %s', self::case($setting), $previous->getMessage()), $previous);
    }

    /**
     * @param list<string> $unknown
     * @param list<string> $known
     */
    public static function unknownEnvironments(DescribedWebsiteSetting $setting, array $unknown, array $known): self
    {
        return new self(\sprintf(
            'The website setting "%s" is restricted to the unknown environment(s) "%s", expected some of "%s".',
            self::case($setting),
            implode('", "', $unknown),
            implode('", "', $known),
        ));
    }

    /**
     * @param list<string> $known
     */
    public static function unknownKernelEnvironment(string $environment, array $known): self
    {
        return new self(\sprintf(
            'The kernel environment "%s" is not one of the environments "%s" of the website settings.',
            $environment,
            implode('", "', $known),
        ));
    }

    private static function case(DescribedWebsiteSetting $setting): string
    {
        return $setting::class . '::' . $setting->name;
    }
}
