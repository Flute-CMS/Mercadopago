<?php

namespace Flute\Modules\Mercadopago\ServiceProviders;

use Flute\Core\Modules\Payments\Events\RegisterPaymentFactoriesEvent;
use Flute\Core\Modules\Payments\Factories\PaymentDriverFactory;
use Flute\Core\Support\ModuleServiceProvider;
use Flute\Modules\Mercadopago\Listeners\PaymentListener;
use Flute\Modules\Mercadopago\Omnipay\MercadopagoDriver;

class MercadopagoServiceProvider extends ModuleServiceProvider
{
    public array $extensions = [];

    public function boot(\DI\Container $container): void
    {
        $this->bootstrapModule();
        $this->loadTranslations();
        $this->loadViews('Resources/views', 'flute-mercadopago');

        app(PaymentDriverFactory::class)->register('Mercadopago', MercadopagoDriver::class);

        events()->addDeferredListener(RegisterPaymentFactoriesEvent::NAME, [
            PaymentListener::class,
            'registerMercadopago',
        ]);
    }

    public function register(\DI\Container $container): void
    {
    }
}
