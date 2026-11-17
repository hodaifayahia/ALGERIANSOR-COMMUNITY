<?php

namespace App\Support\PublicSite;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Node;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;

/**
 * CommonMark extension of SafeMarkdown that renders Markdown images (inline or by reference) as their alternative
 * text. An `<img>` written in admin Markdown would make every visitor's browser request its host on page load, before
 * any consent (golden rule 10, P3-G); the text keeps the meaning of the image.
 *
 * Registered above the default image renderer (priority 0), which therefore never runs. Stateless.
 */
final class ImageAltTextExtension implements ExtensionInterface, NodeRendererInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addRenderer(Image::class, $this, 10);
    }

    public function render(Node $node, ChildNodeRendererInterface $childRenderer): string
    {
        Image::assertInstanceOf($node);

        return $childRenderer->renderNodes($node->children());
    }
}
