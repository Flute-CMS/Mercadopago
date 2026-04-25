<?php

namespace Omnipay\Mercadopago\Traits;

trait Parametrable
{
    public function setKey($value): self
    {
        return $this->setParameter('key', $value);
    }

    public function getKey(): ?string
    {
        $value = $this->getParameter('key');

        return $value === null ? null : trim((string) $value);
    }

    public function setSecret($value): self
    {
        return $this->setParameter('secret', $value);
    }

    public function getSecret(): ?string
    {
        $value = $this->getParameter('secret');

        return $value === null ? null : trim((string) $value);
    }

    public function setCurrency($value): self
    {
        return $this->setParameter('currency', $value);
    }

    public function getCurrency(): ?string
    {
        $value = $this->getParameter('currency');

        return $value === null || $value === '' ? null : strtoupper(trim((string) $value));
    }

    public function setTestMode($value): self
    {
        return $this->setParameter('testMode', $value);
    }

    public function getTestMode(): bool
    {
        return filter_var($this->getParameter('testMode'), FILTER_VALIDATE_BOOLEAN) ?? false;
    }
}
