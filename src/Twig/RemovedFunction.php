<?php declare(strict_types=1);

namespace Neusta\Pimcore\WebsiteSettingsBundle\Twig;

use Twig\Attribute\FirstClassTwigCallableReady;
use Twig\Error\SyntaxError;
use Twig\Node\Expression\FunctionExpression;
use Twig\Node\Node;
use Twig\TwigFunction;

/**
 * The node of a removed function: fails when the template is compiled, so `lint:twig` finds every call.
 *
 * @internal
 */
final class RemovedFunction extends FunctionExpression
{
    /**
     * @throws SyntaxError
     */
    #[FirstClassTwigCallableReady]
    // @phpstan-ignore constructor.unusedParameter (Twig creates the node with the arguments of the call)
    public function __construct(TwigFunction|string $function, Node $arguments, int $lineno)
    {
        $name = $function instanceof TwigFunction ? $function->getName() : $function;

        throw new SyntaxError(\sprintf('The function "%s" is removed, use "website_settings" instead.', $name), $lineno);
    }
}
