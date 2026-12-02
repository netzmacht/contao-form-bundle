<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Tests\Form;

use Contao\CoreBundle\Altcha\Altcha;
use InvalidArgumentException;
use Netzmacht\ContaoFormBundle\Form\AltchaType;
use Netzmacht\ContaoFormBundle\Validator\Constraints\AltchaValidator;
use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Extension\FormExtension;
use Symfony\Bridge\Twig\Extension\TranslationExtension;
use Symfony\Bridge\Twig\Form\TwigRendererEngine;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Asset\PathPackage;
use Symfony\Component\Asset\VersionStrategy\EmptyVersionStrategy;
use Symfony\Component\Form\Extension\Core\Type\FormType;
use Symfony\Component\Form\Extension\Validator\ValidatorExtension;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormRenderer;
use Symfony\Component\Form\Forms;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Validator\ConstraintValidatorFactory;
use Symfony\Component\Validator\Validation;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;

use function dirname;
use function htmlspecialchars;
use function json_encode;

use const JSON_THROW_ON_ERROR;

final class AltchaTypeTest extends TestCase
{
    public function testRendersAltchaWidgetLikeContao(): void
    {
        $html = $this->render($this->createForm(['auto' => 'onfocus', 'hide_logo' => true]));

        self::assertStringContainsString('<altcha-widget name="form[altcha]"', $html);
        self::assertStringContainsString(' maxnumber="5000"', $html);
        self::assertStringContainsString(' challengeurl="/_contao/altcha_challenge"', $html);
        self::assertStringContainsString(' workerurl="/assets/altcha/js/worker.js"', $html);
        self::assertStringContainsString(' auto="onfocus"', $html);
        self::assertStringContainsString(' hidelogo', $html);
        self::assertStringNotContainsString('hidefooter', $html);
        self::assertStringContainsString(
            ' strings="' . htmlspecialchars(
                json_encode(
                    [
                        'error'     => 'ERR.altchaWidgetError',
                        'footer'    => 'MSC.altchaFooter',
                        'label'     => 'MSC.altchaLabel',
                        'verified'  => 'MSC.altchaVerified',
                        'verifying' => 'MSC.altchaVerifying',
                        'waitAlert' => 'MSC.altchaWaitAlert',
                    ],
                    JSON_THROW_ON_ERROR,
                ),
            ) . '"',
            $html,
        );
        self::assertStringContainsString(
            '<script src="/assets/altcha/js/altcha.min.js" type="module"></script>',
            $html,
        );
        self::assertStringContainsString('<link rel="stylesheet" href="/assets/altcha/css/altcha.min.css">', $html);
    }

    public function testRendersErrorOnInsecureConnection(): void
    {
        $html = $this->render($this->createForm([], 'http://example.org/'));

        self::assertStringNotContainsString('<altcha-widget', $html);
        self::assertStringContainsString('ERR.altchaInsecureConnection', $html);
    }

    public function testLocalhostIsASecureContext(): void
    {
        $html = $this->render($this->createForm([], 'http://app.localhost/'));

        self::assertStringContainsString('<altcha-widget', $html);
    }

    public function testAcceptsValidPayload(): void
    {
        $form = $this->createForm();

        $form->submit(['altcha' => 'valid']);

        self::assertTrue($form->isValid(), (string) $form->getErrors(true));
        self::assertSame([], $form->getData());
    }

    public function testRejectsInvalidPayload(): void
    {
        $form = $this->createForm();

        $form->submit(['altcha' => 'invalid']);

        self::assertSame(['ERR.altchaVerificationFailed'], $this->errors($form));
    }

    public function testRejectsMalformedPayload(): void
    {
        $form = $this->createForm();

        $form->submit(['altcha' => 'malformed']);

        self::assertSame(['ERR.altchaVerificationFailed'], $this->errors($form));
    }

    public function testRejectsMissingPayload(): void
    {
        $form = $this->createForm();

        $form->submit([]);

        self::assertSame(['ERR.altchaVerificationFailed'], $this->errors($form));
    }

    /** @return list<string> */
    private function errors(FormInterface $form): array
    {
        $errors = [];
        foreach ($form->get('altcha')->getErrors() as $error) {
            self::assertInstanceOf(FormError::class, $error);
            $errors[] = $error->getMessage();
        }

        return $errors;
    }

    /** @param array<string,mixed> $options */
    private function createForm(array $options = [], string $uri = 'https://example.org/'): FormInterface
    {
        return $this->formFactory($uri)
            ->createNamedBuilder('form', FormType::class)
            ->add('altcha', AltchaType::class, $options)
            ->getForm();
    }

    private function formFactory(string $uri): FormFactoryInterface
    {
        $altcha = $this->createStub(Altcha::class);
        $altcha->method('getRangeMax')->willReturn(5000);
        $altcha->method('validate')->willReturnCallback(
            static fn (string $payload): bool => match ($payload) {
                'valid' => true,
                'malformed' => throw new InvalidArgumentException('Invalid payload given.'),
                default => false,
            },
        );

        $router = $this->createStub(UrlGeneratorInterface::class);
        $router->method('generate')->willReturn('/_contao/altcha_challenge');

        $packages = new Packages(
            null,
            [
                'contao-components/altcha' => new PathPackage(
                    '/assets/altcha',
                    new EmptyVersionStrategy(),
                ),
            ],
        );

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $requestStack = new RequestStack();
        $requestStack->push(Request::create($uri));

        $validator = Validation::createValidatorBuilder()
            ->setConstraintValidatorFactory(
                new ConstraintValidatorFactory([AltchaValidator::class => new AltchaValidator($altcha, $translator)]),
            )
            ->getValidator();

        return Forms::createFormFactoryBuilder()
            ->addExtension(new ValidatorExtension($validator))
            ->addType(new AltchaType($altcha, $router, $packages, $requestStack, $translator))
            ->getFormFactory();
    }

    private function render(FormInterface $form): string
    {
        $twig = new Environment(
            new FilesystemLoader(
                [
                    dirname(__DIR__, 2) . '/vendor/symfony/twig-bridge/Resources/views/Form',
                    dirname(__DIR__, 2) . '/src/Resources/views/form',
                ],
            ),
            ['strict_variables' => true],
        );
        $twig->addExtension(new TranslationExtension());
        $twig->addExtension(new FormExtension());
        $twig->addRuntimeLoader(
            new FactoryRuntimeLoader(
                [
                    FormRenderer::class => static fn () => new FormRenderer(
                        new TwigRendererEngine(['form_div_layout.html.twig', 'fields.html.twig'], $twig),
                    ),
                ],
            ),
        );

        return $twig->createTemplate('{{ form_widget(form) }}')->render(['form' => $form->createView()]);
    }
}
