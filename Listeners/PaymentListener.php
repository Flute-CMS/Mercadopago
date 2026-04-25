<?php

namespace Flute\Modules\Mercadopago\Listeners;

class PaymentListener
{
    public static function registerMercadopago(): void
    {
        app()->getLoader()->addPsr4('Omnipay\\Mercadopago\\', module_path('Mercadopago', 'Omnipay/'));
        app()->getLoader()->register();
    }
}
