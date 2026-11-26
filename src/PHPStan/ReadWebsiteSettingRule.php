<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Exception\GetterMismatch;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\Setting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;

/**
 * Checks the reads of a {@see WebsiteSettingReader} against the description of the setting,
 * as the getter verification and the deprecations do at runtime.
 *
 * @implements Rule<MethodCall>
 *
 * @internal
 */
final readonly class ReadWebsiteSettingRule implements Rule
{
    private const array GETTERS = [
        'getBool' => Type::Bool,
        'getString' => Type::Text,
        'getAsset' => Type::Asset,
        'getDocument' => Type::Document,
        'getObject' => Type::Object,
        'get' => null,
    ];

    public function __construct(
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
        if (!$node->name instanceof Identifier || $node->isFirstClassCallable()) {
            return [];
        }

        $getter = $node->name->toString();
        if (!\array_key_exists($getter, self::GETTERS)) {
            return [];
        }

        if (!(new ObjectType(WebsiteSettingReader::class))->isSuperTypeOf($scope->getType($node->var))->yes()) {
            return [];
        }

        if (null === $name = $this->name($node, $scope)) {
            return [];
        }

        if ($name instanceof \BackedEnum && !\is_string($name->value)) {
            return [RuleErrorBuilder::message(\sprintf('Website setting names must be strings, but "%s" is backed by int.', $name::class))
                ->identifier('websiteSetting.intBackedName')
                ->build()];
        }

        if (null === $setting = $this->settings->find($name)) {
            return [];
        }

        if (null === $declared = self::metadata($setting)) {
            return [];
        }

        $errors = [];
        if (null !== $declared->deprecated) {
            $errors[] = RuleErrorBuilder::message(\sprintf('Reads the deprecated website setting "%s": %s', SettingName::resolve($setting), $declared->deprecated))
                ->identifier('websiteSetting.deprecated')
                ->build();
        }

        if (null !== $mismatch = $this->mismatch($node, $scope, $getter, $setting, $declared)) {
            $errors[] = $mismatch;
        }

        return $errors;
    }

    /**
     * The name the call reads, if it is a single string or enum case.
     */
    private function name(MethodCall $call, Scope $scope): string|\BackedEnum|null
    {
        if (null === $argument = self::argument($call, 0, 'name')) {
            return null;
        }

        $type = $scope->getType($argument->value);

        if (1 === \count($cases = $type->getEnumCases())) {
            $case = $this->settings->enumCase($cases[0]->getClassName(), $cases[0]->getEnumCaseName());

            return $case instanceof \BackedEnum ? $case : null;
        }

        if (1 === \count($strings = $type->getConstantStrings())) {
            return $strings[0]->getValue();
        }

        return null;
    }

    private function mismatch(MethodCall $call, Scope $scope, string $getter, DescribedWebsiteSetting $setting, Setting $declared): ?IdentifierRuleError
    {
        $context = $this->context($call, $scope, $getter, $setting);

        if (null === $context) {
            // without the format, only a declaration without one is known not to fit get()
            if ('get' !== $getter || null === self::argument($call, 1, 'format') || null !== $declared->format) {
                return null;
            }

            return self::mismatchError(\sprintf(
                'get() cannot read the website setting "%s" with a format, it is declared as type "%s" without one.',
                SettingName::resolve($setting),
                $declared->type->value,
            ));
        }

        if ($context->fits($declared)) {
            return null;
        }

        return self::mismatchError(GetterMismatch::forRead($context, $declared)->getMessage());
    }

    /**
     * The context of the read, null if it is get() with a format that cannot be created.
     */
    private function context(MethodCall $call, Scope $scope, string $getter, DescribedWebsiteSetting $setting): ?ReadContext
    {
        $name = SettingName::resolve($setting);
        $type = self::GETTERS[$getter];

        if (null !== $type) {
            return new ReadContext($name, $getter, $type, null, $setting);
        }

        if (null === $formatArgument = self::argument($call, 1, 'format')) {
            return null;
        }

        if (null === $format = $this->format($formatArgument->value, $scope)) {
            return null;
        }

        return new ReadContext($name, $getter, $format->type(), $format, $setting);
    }

    /**
     * Creates the format of a `new` expression with constant arguments, null for any other expression.
     *
     * @return ValueFormat<mixed>|null
     */
    private function format(Expr $expression, Scope $scope): ?ValueFormat
    {
        if (!$expression instanceof New_ || !$expression->class instanceof Name) {
            return null;
        }

        $arguments = [];
        foreach ($expression->getArgs() as $argument) {
            if ($argument->unpack) {
                return null;
            }

            if (1 !== \count($values = $scope->getType($argument->value)->getConstantScalarValues())) {
                return null;
            }

            if (null === $argument->name) {
                $arguments[] = $values[0];
            } else {
                $arguments[$argument->name->toString()] = $values[0];
            }
        }

        return $this->settings->format($scope->resolveName($expression->class), $arguments);
    }

    private static function argument(MethodCall $call, int $position, string $name): ?Arg
    {
        foreach ($call->getArgs() as $index => $argument) {
            if ($argument->unpack) {
                return null;
            }

            $matches = null === $argument->name
                ? $position === $index
                : $name === $argument->name->toString();

            if ($matches) {
                return $argument;
            }
        }

        return null;
    }

    private static function metadata(DescribedWebsiteSetting $setting): ?Setting
    {
        try {
            return $setting->metadata();
        } catch (\Throwable) {
            // reported when the container is built
            return null;
        }
    }

    private static function mismatchError(string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier('websiteSetting.getterMismatch')->build();
    }
}
