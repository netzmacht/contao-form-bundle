<?php

declare(strict_types=1);

namespace Netzmacht\ContaoFormBundle\Form;

use Contao\CoreBundle\Altcha\Altcha;
use Contao\CoreBundle\Controller\AltchaController;
use Netzmacht\ContaoFormBundle\Validator\Constraints\Altcha as AltchaConstraint;
use Override;
use Symfony\Component\Asset\Packages;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function in_array;
use function json_encode;
use function str_ends_with;

use const JSON_THROW_ON_ERROR;

/**
 * Spam protection by Altcha like the altcha form field of Contao (Contao 5.4+).
 *
 * The field renders the altcha-widget, which solves a proof of work challenge provided by Contao. The submitted payload
 * is validated by the Altcha service of Contao and is not mapped to the data of the form. Like Contao, the widget
 * requires a secure context (HTTPS or localhost).
 *
 * The Altcha service of Contao is internal, Contao provides no public API for it. Its form field uses it as well. A
 * change of the service in a later Contao version might require an update of this type.
 */
final class AltchaType extends AbstractType
{
    private const string ASSET_PACKAGE = 'contao-components/altcha';

    /**
     * @param Altcha                $altcha       The Altcha service of Contao.
     * @param UrlGeneratorInterface $router       The router.
     * @param Packages              $packages     The asset packages.
     * @param RequestStack          $requestStack The request stack.
     * @param TranslatorInterface   $translator   The translator.
     */
    public function __construct(
        private readonly Altcha $altcha,
        private readonly UrlGeneratorInterface $router,
        private readonly Packages $packages,
        private readonly RequestStack $requestStack,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'compound'    => false,
                'mapped'      => false,
                'required'    => true,
                'constraints' => [new AltchaConstraint()],
                'auto'        => null,
                'hide_logo'   => false,
                'hide_footer' => false,
                'floating'    => false,
            ],
        );

        $resolver->setAllowedValues('auto', [null, 'off', 'onfocus', 'onload', 'onsubmit']);
        $resolver->setAllowedTypes('hide_logo', 'bool');
        $resolver->setAllowedTypes('hide_footer', 'bool');
        $resolver->setAllowedTypes('floating', 'bool');
    }

    /** {@inheritDoc} */
    #[Override]
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        /** @psalm-suppress InternalMethod - Contao provides no public API for Altcha, see the class comment */
        $maxNumber = $this->altcha->getRangeMax();

        $view->vars['altcha_secure']     = $this->isSecureContext();
        $view->vars['altcha_script_url'] = $this->packages->getUrl('js/altcha.min.js', self::ASSET_PACKAGE);
        $view->vars['altcha_style_url']  = $this->packages->getUrl('css/altcha.min.css', self::ASSET_PACKAGE);
        $view->vars['altcha_attributes'] = [
            'name'         => $view->vars['full_name'],
            'maxnumber'    => $maxNumber,
            'challengeurl' => $this->router->generate(AltchaController::class),
            'workerurl'    => $this->packages->getUrl('js/worker.js', self::ASSET_PACKAGE),
            'strings'      => $this->getLocalization(),
            'auto'         => $options['auto'],
            'hidelogo'     => $options['hide_logo'],
            'hidefooter'   => $options['hide_footer'],
            'floating'     => $options['floating'],
        ];
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return 'contao_altcha';
    }

    /**
     * Like Contao, a secure context is required. Besides HTTPS, the hosts 127.0.0.1, localhost and *.localhost are
     * secure contexts.
     */
    private function isSecureContext(): bool
    {
        $request = $this->requestStack->getCurrentRequest();
        if ($request === null) {
            return false;
        }

        if ($request->isSecure()) {
            return true;
        }

        $host = $request->getHost();

        return in_array($host, ['127.0.0.1', 'localhost'], true) || str_ends_with($host, '.localhost');
    }

    private function getLocalization(): string
    {
        return json_encode(
            [
                'error'     => $this->translator->trans('ERR.altchaWidgetError', [], 'contao_default'),
                'footer'    => $this->translator->trans('MSC.altchaFooter', [], 'contao_default'),
                'label'     => $this->translator->trans('MSC.altchaLabel', [], 'contao_default'),
                'verified'  => $this->translator->trans('MSC.altchaVerified', [], 'contao_default'),
                'verifying' => $this->translator->trans('MSC.altchaVerifying', [], 'contao_default'),
                'waitAlert' => $this->translator->trans('MSC.altchaWaitAlert', [], 'contao_default'),
            ],
            JSON_THROW_ON_ERROR,
        );
    }
}
