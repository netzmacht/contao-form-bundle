<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Twig;

use Contao\CoreBundle\Framework\Adapter;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\Image;
use Netzmacht\Contao\Toolkit\Security\Csrf\CsrfTokenProvider;
use Netzmacht\ContaoFormBundle\Twig\TwigExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

use function implode;

final class TwigExtensionTest extends TestCase
{
    public function testRendersBackendIconByContao(): void
    {
        $image = $this->createStub(Adapter::class);
        $image->method('__call')->willReturnCallback(
            static fn (string $method, array $arguments): string => $method . '(' . implode(',', $arguments) . ')',
        );

        $framework = $this->createMock(ContaoFramework::class);
        $framework->expects(self::once())->method('getAdapter')->with(Image::class)->willReturn($image);

        $twig = new Environment(new ArrayLoader(['icon' => "{{ contao_form_backend_icon('copy.svg', 'Copy') }}"]));
        $twig->addExtension(new TwigExtension(
            new CsrfTokenProvider($this->createStub(CsrfTokenManagerInterface::class), 'token'),
            $framework,
        ));

        self::assertSame('getHtml(copy.svg,Copy)', $twig->render('icon'));
    }
}
