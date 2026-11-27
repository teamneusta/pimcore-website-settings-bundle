<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use Neusta\Pimcore\WebsiteSettingsBundle\Reader\ReadsWebsiteSetting;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Checks the declarations of {@see ReadsWebsiteSetting}, which the reads of the method otherwise ignore if they are
 * invalid or name a class parameter the method does not have.
 *
 * @implements Rule<InClassMethodNode>
 *
 * @internal
 */
final readonly class ReadsWebsiteSettingAttributeRule implements Rule
{
    public function __construct(
        private DescribedSettings $settings,
    ) {
    }

    #[\Override]
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $method = $node->getMethodReflection();

        try {
            $attribute = $this->settings->declaredReadsWebsiteSetting($node->getClassReflection(), $method->getName());
        } catch (\InvalidArgumentException $exception) {
            return [self::error(\sprintf('The #[ReadsWebsiteSetting] of %s() is invalid: %s', $method->getName(), $exception->getMessage()))];
        } catch (\ReflectionException) {
            // a method PHPStan knows, but not from the code, e.g. from a stub
            return [];
        }

        if (null === $attribute?->classParameter) {
            return [];
        }

        foreach ($method->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                if ($attribute->classParameter === $parameter->getName()) {
                    return [];
                }
            }
        }

        return [self::error(\sprintf(
            'The class parameter "%s" of #[ReadsWebsiteSetting] is not a parameter of %s().',
            $attribute->classParameter,
            $method->getName(),
        ))];
    }

    private static function error(string $message): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier('websiteSetting.invalidAttribute')->build();
    }
}
