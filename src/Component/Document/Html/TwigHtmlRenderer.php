<?php

declare(strict_types=1);

namespace App\Component\Document\Html;

use App\Component\Document\Contract\HtmlRendererInterface;
use App\Component\Document\Dto\RenderedHtml;
use App\Component\Document\Dto\TemplateDefinition;
use App\Component\Document\Exception\DocumentRenderException;
use Twig\Environment;
use Twig\Error\Error as TwigError;
use Twig\Loader\FilesystemLoader;

/**
 * Renders Twig templates to HTML. Each template definition carries its own
 * directory, so templates from different modules can coexist.
 *
 * This mirrors the behaviour of the legacy TwigRenderService but works
 * through the new HtmlRendererInterface contract.
 */
final class TwigHtmlRenderer implements HtmlRendererInterface
{
    /** @var array<string, Environment> */
    private array $environments = [];

    public function render(TemplateDefinition $template, array $variables): RenderedHtml
    {
        try {
            $twig = $this->getEnvironment($template->templateDirectory);
            $html = $twig->render($template->templateName, $variables);

            return new RenderedHtml($html);
        } catch (TwigError $e) {
            throw DocumentRenderException::fromTwigError($template->templateName, $e);
        }
    }

    private function getEnvironment(string $directory): Environment
    {
        if (!isset($this->environments[$directory])) {
            $this->environments[$directory] = new Environment(
                new FilesystemLoader($directory),
            );
        }

        return $this->environments[$directory];
    }
}
