<?php

namespace Omnipay\Mercadopago;

use Omnipay\Common\AbstractGateway;
use Omnipay\Mercadopago\Message\CompletePurchaseRequest;
use Omnipay\Mercadopago\Message\PurchaseRequest;
use Omnipay\Mercadopago\Traits\Parametrable;

/**
 * Omnipay adapter for MercadoPago Checkout preferences.
 * Only implements purchase & completePurchase calls needed by Flute CMS.
 */
class Gateway extends AbstractGateway
{
    use Parametrable;

    public function getName()
    {
        return 'Mercado Pago Checkout Pro';
    }

    public function getDefaultParameters(): array
    {
        return [
            'key' => '',
            'secret' => '',
            'currency' => 'BRL',
            'testMode' => false,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function purchase(array $parameters = [])
    {
        return $this->createRequest(PurchaseRequest::class, $parameters);
    }

    /**
     * {@inheritdoc}
     */
    public function completePurchase(array $parameters = [])
    {
        return $this->createRequest(CompletePurchaseRequest::class, $parameters);
    }
}
