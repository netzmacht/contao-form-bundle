<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Twig;

use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Image;
use Netzmacht\Contao\Toolkit\Security\Csrf\CsrfTokenProvider;
use Override;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class TwigExtension extends AbstractExtension
{
    /**
     * @param CsrfTokenProvider $csrfTokenProvider Csrf token manager.
     * @param ContaoFramework   $framework         Contao framework.
     */
    public function __construct(
        private readonly CsrfTokenProvider $csrfTokenProvider,
        private readonly ContaoFramework $framework,
    ) {
    }

    /** @return list<TwigFunction> */
    #[Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('contao_request_token', [$this, 'requestToken']),
            new TwigFunction('contao_form_backend_icon', [$this, 'backendIcon'], ['is_safe' => ['html']]),
        ];
    }

    public function requestToken(): string
    {
        return $this->csrfTokenProvider->getTokenValue();
    }

    /**
     * Render an icon of the backend theme. Unlike the function backend_icon of Contao, it is available in every
     * supported Contao version.
     *
     * @param string $icon  The name of the icon, e.g. copy.svg.
     * @param string $label The alternative text.
     */
    public function backendIcon(string $icon, string $label = ''): string
    {
        return (string) $this->framework->getAdapter(Image::class)->__call('getHtml', [$icon, $label]);
    }
}
