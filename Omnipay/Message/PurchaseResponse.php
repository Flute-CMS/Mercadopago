<?php

namespace Omnipay\Mercadopago\Message;

use Omnipay\Common\Message\AbstractResponse;
use Omnipay\Common\Message\RedirectResponseInterface;

class PurchaseResponse extends AbstractResponse implements RedirectResponseInterface
{
    public function isSuccessful()
    {
        return false;
    }

    public function isRedirect()
    {
        return $this->getRedirectUrl() !== '';
    }

    public function getRedirectUrl()
    {
        $testMode = $this->data['testMode'] ?? false;
        $field = $testMode ? 'sandbox_init_point' : 'init_point';

        return $this->data[$field] ?? $this->data['init_point'] ?? $this->data['sandbox_init_point'] ?? '';
    }

    public function getTransactionId()
    {
        return $this->data['transactionId'] ?? $this->data['external_reference'] ?? null;
    }

    public function getTransactionReference()
    {
        return $this->data['id'] ?? null;
    }

    public function getMessage()
    {
        return $this->data['message'] ?? null;
    }

    public function getData()
    {
        return $this->data;
    }

    public function getRedirectMethod()
    {
        return 'GET';
    }

    public function getRedirectData()
    {
        return [];
    }
}
