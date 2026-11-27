<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\PimcoreWebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\Test\InMemoryWebsiteSettingReader;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ParametersAcceptorSelector;
use PHPStan\Type\ExpressionTypeResolverExtension;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;
use PHPStan\Type\TypeCombinator;

/**
 * Removes null from the type of a read of a setting with a default, as the reader returns the default instead.
 * Applies to the {@see WebsiteSettingReader} service and to methods marked with {@see ReadsWebsiteSetting},
 * which are expected to return what the reader returns; not to the readers that apply no defaults.
 *
 * @internal
 */
final readonly class DefaultedReadTypeExtension implements ExpressionTypeResolverExtension
{
    /**
     * Readers without the decorators of the service: the in-memory reader applies defaults only if given the enums.
     */
    private const array WITHOUT_DEFAULTS = [PimcoreWebsiteSettingReader::class, InMemoryWebsiteSettingReader::class];

    public function __construct(
        private WebsiteSettingReads $reads,
        private DescribedSettings $settings,
    ) {
    }

    #[\Override]
    public function getType(Expr $expr, Scope $scope): ?Type
    {
        if (!$expr instanceof MethodCall) {
            return null;
        }

        if (null === $read = $this->reads->read($expr, $scope)) {
            return null;
        }

        // reported by the ReadWebsiteSettingRule
        if ($read->name instanceof \BackedEnum && !\is_string($read->name->value)) {
            return null;
        }

        $callee = $scope->getType($expr->var);
        if (null === $read->attribute && self::appliesNoDefaults($callee)) {
            return null;
        }

        // only the settings of the configured enums get their default at runtime
        if (null === $setting = $this->settings->configured($read->name)) {
            return null;
        }

        if (null === $declared = $this->settings->metadata($setting)) {
            return null;
        }

        $context = $this->reads->context($expr, $scope, $read, $setting);
        if (null === $context || !$context->receivesDefault($declared)) {
            return null;
        }

        if (null === $method = $scope->getMethodReflection($callee, $read->method)) {
            return null;
        }

        // the type of the method's declaration with the arguments, never the type of this call, which would recurse
        $acceptor = ParametersAcceptorSelector::selectFromArgs($scope, $expr->getArgs(), $method->getVariants(), $method->getNamedArgumentsVariants());

        return TypeCombinator::removeNull($acceptor->getReturnType());
    }

    private static function appliesNoDefaults(Type $callee): bool
    {
        foreach (self::WITHOUT_DEFAULTS as $class) {
            if ((new ObjectType($class))->isSuperTypeOf($callee)->yes()) {
                return true;
            }
        }

        return false;
    }
}
