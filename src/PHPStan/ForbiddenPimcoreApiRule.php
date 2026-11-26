<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\Type;

/**
 * Reports the use of Pimcore's API for website settings, which bypasses the reader and writer of the bundle.
 *
 * @implements Rule<CallLike>
 *
 * @internal
 */
final class ForbiddenPimcoreApiRule implements Rule
{
    private const string READER = 'WebsiteSettingReader';
    private const string WRITER = 'WebsiteSettingWriter';

    /**
     * The forbidden static methods by class, with what to use instead; the internal ones are reported by PHPStan anyway.
     */
    private const array STATIC_METHODS = [
        'Pimcore\Config' => [
            'getwebsiteconfig' => self::READER,
            'getwebsiteconfigvalue' => self::READER,
        ],
        'Pimcore\Model\WebsiteSetting' => [
            'getbyname' => self::READER,
            'getbyid' => self::READER,
        ],
    ];

    /**
     * The forbidden methods by class, with what to use instead.
     */
    private const array METHODS = [
        'Pimcore\Model\WebsiteSetting' => [
            'save' => self::WRITER,
            'delete' => self::WRITER,
        ],
    ];

    #[\Override]
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    #[\Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node instanceof StaticCall && $node->class instanceof Name) {
            return $this->check($node->name, new ObjectType($scope->resolveName($node->class)), self::STATIC_METHODS);
        }

        if ($node instanceof MethodCall) {
            return $this->check($node->name, $scope->getType($node->var), self::METHODS);
        }

        return [];
    }

    /**
     * @param array<string, array<lowercase-string, string>> $forbidden the methods by class
     *
     * @return list<\PHPStan\Rules\IdentifierRuleError>
     */
    private function check(Node $name, Type $callee, array $forbidden): array
    {
        if (!$name instanceof Identifier) {
            return [];
        }

        $method = $name->toLowerString();

        foreach ($forbidden as $class => $methods) {
            if (!\array_key_exists($method, $methods)) {
                continue;
            }

            if (!(new ObjectType($class))->isSuperTypeOf($callee)->yes()) {
                continue;
            }

            return [RuleErrorBuilder::message(\sprintf(
                'Calls %s::%s(), which bypasses the website settings bundle: use its %s instead.',
                $class,
                $name->toString(),
                $methods[$method],
            ))->identifier('websiteSetting.pimcoreApi')->build()];
        }

        return [];
    }
}
