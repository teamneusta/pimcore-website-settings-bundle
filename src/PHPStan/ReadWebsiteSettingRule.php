<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Documentation\FormatLabel;
use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks the reads of a {@see WebsiteSettingReader}, and of methods marked with {@see ReadsWebsiteSetting},
 * against the description of the setting, as the getter verification and the deprecations do at runtime.
 *
 * @implements Rule<MethodCall>
 *
 * @internal
 */
final readonly class ReadWebsiteSettingRule implements Rule
{
    public function __construct(
        private WebsiteSettingReads $reads,
        private DescribedSettings $settings,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (null === $read = $this->reads->read($node, $scope)) {
            return [];
        }

        if ($read->name instanceof \BackedEnum && !\is_string($read->name->value)) {
            return [RuleErrorBuilder::message(\sprintf('Website setting names must be strings, but "%s" is backed by int.', $read->name::class))
                ->identifier('websiteSetting.intBackedName')
                ->build()];
        }

        if (null === $setting = $this->settings->find($read->name)) {
            return [];
        }

        if (null === $declared = $this->settings->metadata($setting)) {
            return [];
        }

        $errors = [];
        if (null !== $declared->deprecated) {
            $errors[] = RuleErrorBuilder::message(\sprintf('Reads the deprecated website setting "%s": %s', SettingName::resolve($setting), $declared->deprecated))
                ->identifier('websiteSetting.deprecated')
                ->build();
        }

        if (null !== $mismatch = $this->mismatch($node, $scope, $read, $setting, $declared)) {
            $errors[] = $mismatch;
        }

        return $errors;
    }

    private function mismatch(MethodCall $call, Scope $scope, ReadCall $read, DescribedWebsiteSetting $setting, Setting $declared): ?IdentifierRuleError
    {
        if (null === $context = $this->reads->context($call, $scope, $read, $setting)) {
            // without the format, only a declaration without one is known not to fit get()
            if ('get' !== $read->method || null === WebsiteSettingReads::argument($call, 1, 'format') || null !== $declared->format) {
                return null;
            }

            return self::mismatchError(\sprintf(
                'get() cannot read the website setting "%s" with a format, it is declared as type "%s" without one.',
                SettingName::resolve($setting),
                $declared->type->value,
            ));
        }

        if (!$context->fits($declared)) {
            return self::mismatchError(GetterMismatch::forRead($context, $declared)->getMessage());
        }

        return $this->classMismatch($call, $scope, $read, $setting, $declared);
    }

    /**
     * A typed getter that reads another class than declared; a setting declared without a class fits any.
     */
    private function classMismatch(MethodCall $call, Scope $scope, ReadCall $read, DescribedWebsiteSetting $setting, Setting $declared): ?IdentifierRuleError
    {
        if (null === $declared->format) {
            return null;
        }

        if (null === $class = WebsiteSettingReads::readClass($call, $scope, $read)) {
            return null;
        }

        if (null === $format = $this->reads->classFormat($declared->type, $class)) {
            return null;
        }

        if ($format->accepts($declared->format)) {
            return null;
        }

        return self::mismatchError(\sprintf(
            '%s() cannot read the website setting "%s" as "%s", it is declared with the format "%s".',
            $read->method,
            SettingName::resolve($setting),
            $class,
            FormatLabel::of($declared->format),
        ));
    }

    private static function mismatchError(string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier('websiteSetting.getterMismatch')->build();
    }
}
