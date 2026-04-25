<?php

namespace Omnipay\Mercadopago\Message;

use Omnipay\Common\Message\AbstractResponse;
use Omnipay\Common\Message\RedirectResponseInterface;

class CompletePurchaseResponse extends AbstractResponse implements RedirectResponseInterface
{
    public function isSuccessful(): bool
    {
        return ( $this->data['status'] ?? '' ) === 'approved';
    }

    public function getTransactionId()
    {
        return $this->data['external_reference'] ?? null;
    }

    public function getTransactionReference()
    {
        return $this->data['id'] ?? null; // MercadoPago payment id
    }

    public function getAmount()
    {
        $amount = $this->data['transaction_amount'] ?? $this->data['transaction_details']['total_paid_amount'] ?? null;

        if ($amount === null || !is_scalar($amount)) {
            return null;
        }

        return number_format((float) $amount, 2, '.', '');
    }

    public function getMessage()
    {
        return $this->data['status_detail'] ?? $this->data['status'] ?? null;
    }

    public function getData()
    {
        return $this->data;
    }

    public function isRedirect()
    {
        return false;
    }

    public function getRedirectUrl()
    {
        return null;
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
