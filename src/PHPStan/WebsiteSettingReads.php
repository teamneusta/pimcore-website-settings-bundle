<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Format\AssetOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\DocumentOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ObjectOf;
use Neusta\Pimcore\WebsiteSettingsBundle\Format\ValueFormat;
use Neusta\Pimcore\WebsiteSettingsBundle\Metadata\DescribedWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadContext;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use Neusta\Pimcore\WebsiteSettingsBundle\Reader\WebsiteSettingReader;
use Neusta\Pimcore\WebsiteSettingsBundle\SettingName;
use Neusta\Pimcore\WebsiteSettingsBundle\Type as SettingType;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * Recognizes the reads of website settings while analysing: the getters of a {@see WebsiteSettingReader}
 * and the methods marked with {@see ReadsWebsiteSetting}.
 *
 * @internal
 */
final readonly class WebsiteSettingReads
{
    private const array GETTERS = [
        'getBool' => SettingType::Bool,
        'getString' => SettingType::Text,
        'getAsset' => SettingType::Asset,
        'getDocument' => SettingType::Document,
        'getObject' => SettingType::Object,
        'get' => null,
    ];

    public function __construct(
        private DescribedSettings $settings,
    ) {
    }

    /**
     * The read of the call, null if it reads no website setting or its name is not a single string or enum case.
     */
    public function read(MethodCall $call, Scope $scope): ?ReadCall
    {
        if (!$call->name instanceof Identifier || $call->isFirstClassCallable()) {
            return null;
        }

        $method = $call->name->toString();
        $callee = $scope->getType($call->var);

        if (self::isGetterOfTheBundle($method, $callee)) {
            $attribute = null;
            $nameArgument = self::argument($call, 0, 'name');
        } else {
            if (null === $attribute = $this->settings->readsWebsiteSetting($callee->getObjectClassReflections(), $method)) {
                return null;
            }

            $nameArgument = self::argument($call, 0, self::firstParameterName($scope, $callee, $method));
        }

        if (null === $name = $this->name($nameArgument, $scope)) {
            return null;
        }

        return new ReadCall($method, $attribute, $name);
    }

    /**
     * The context of the read, as the decorators of the reader see it at runtime;
     * null if it is get() with a format that cannot be created.
     */
    public function context(MethodCall $call, Scope $scope, ReadCall $read, DescribedWebsiteSetting $setting): ?ReadContext
    {
        $name = SettingName::resolve($setting);

        if (null !== $read->attribute) {
            return new ReadContext($name, $read->method, $read->attribute->type, $read->attribute->format, $setting);
        }

        if (null !== $type = self::GETTERS[$read->method] ?? null) {
            return new ReadContext($name, $read->method, $type, null, $setting);
        }

        if (null === $formatArgument = self::argument($call, 1, 'format')) {
            return null;
        }

        if (null === $format = $this->format($formatArgument->value, $scope)) {
            return null;
        }

        return new ReadContext($name, $read->method, $format->type(), $format, $setting);
    }

    /**
     * The element class a marked method reads, e.g. `Page` of `getTypedDocument($setting, Page::class)`;
     * null if the method takes no class or the argument is not a single class name.
     */
    public static function readClass(MethodCall $call, Scope $scope, ReadCall $read): ?string
    {
        if (null === $parameter = $read->attribute?->classParameter) {
            return null;
        }

        $position = self::parameterPosition($scope, $scope->getType($call->var), $read->method, $parameter);
        if (null === $position) {
            return null;
        }

        if (null === $argument = self::argument($call, $position, $parameter)) {
            return null;
        }

        if (1 !== \count($classes = $scope->getType($argument->value)->getConstantStrings())) {
            return null;
        }

        return $classes[0]->getValue();
    }

    /**
     * The format that reads an element of the class, e.g. `DocumentOf(Page)`; null if it cannot be created.
     *
     * @return ValueFormat<mixed>|null
     */
    public function classFormat(SettingType $type, string $class): ?ValueFormat
    {
        $format = match ($type) {
            SettingType::Asset => AssetOf::class,
            SettingType::Document => DocumentOf::class,
            SettingType::Object => ObjectOf::class,
            default => null,
        };

        if (null === $format) {
            return null;
        }

        return $this->settings->format($format, [$class]);
    }

    public static function argument(MethodCall $call, int $position, ?string $name): ?Arg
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

    private static function isGetterOfTheBundle(string $method, Type $callee): bool
    {
        return \array_key_exists($method, self::GETTERS)
            && (new ObjectType(WebsiteSettingReader::class))->isSuperTypeOf($callee)->yes();
    }

    private static function parameterPosition(Scope $scope, Type $callee, string $method, string $name): ?int
    {
        foreach ($scope->getMethodReflection($callee, $method)?->getVariants() ?? [] as $variant) {
            foreach ($variant->getParameters() as $position => $parameter) {
                if ($name === $parameter->getName()) {
                    return $position;
                }
            }
        }

        return null;
    }

    private static function firstParameterName(Scope $scope, Type $callee, string $method): ?string
    {
        foreach ($scope->getMethodReflection($callee, $method)?->getVariants() ?? [] as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                return $parameter->getName();
            }
        }

        return null;
    }

    /**
     * The name the argument reads, if it is a single string or enum case.
     */
    private function name(?Arg $argument, Scope $scope): string|\BackedEnum|null
    {
        if (null === $argument) {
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
}
