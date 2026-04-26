<?php

namespace App\Component\PdfGenerator;

use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Loader\FilesystemLoader;
use Twig\Loader\LoaderInterface;

class TwigRenderService
{
    private string $kernelRootDir;

    public function __construct(string $kernelRootDir)
    {
        $this->kernelRootDir = $kernelRootDir;
    }

    public function buildTemplate(string $fileName, array $config): string
    {
        return $this->renderTemplate($fileName, $config);
    }

    /**
     * @throws SyntaxError
     * @throws RuntimeError
     * @throws LoaderError
     */
    private function renderTemplate(string $blockName, array $config): string
    {
        $loader = $this->buildArrayLoader();
        $twig = new Environment($loader);

        return $twig->render($blockName, $config);
    }

    private function getTemplatePath(): string
    {
        return sprintf('%s/%s', $this->kernelRootDir, 'src/Resources/pdf-template/');
    }

    private function buildArrayLoader(): LoaderInterface
    {
        return new FilesystemLoader($this->getTemplatePath());
    }
}
