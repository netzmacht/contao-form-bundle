<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Twig;

use Netzmacht\Contao\Toolkit\Security\Csrf\CsrfTokenProvider;
use Netzmacht\ContaoFormBundle\Twig\TwigExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Twig\Environment;
use Twig\Loader\ArrayLoader;

final class TwigExtensionTest extends TestCase
{
    public function testRendersContaoRequestToken(): void
    {
        $tokenManager = $this->createStub(CsrfTokenManagerInterface::class);
        $tokenManager->method('getToken')->willReturn(new CsrfToken('token', 'abc123'));

        $twig = new Environment(new ArrayLoader(['token' => '{{ contao_request_token() }}']));
        $twig->addExtension(new TwigExtension(new CsrfTokenProvider($tokenManager, 'token')));

        self::assertSame('abc123', $twig->render('token'));
    }
}
