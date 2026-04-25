<?php

namespace Omnipay\Mercadopago\Message;

use Omnipay\Common\Exception\InvalidRequestException;
use Omnipay\Common\Message\ResponseInterface;
use Throwable;

class PurchaseRequest extends AbstractRequest
{
    public function getData()
    {
        $this->validate('key', 'amount', 'transactionId', 'notifyUrl');

        $description = $this->getDescription() ?: 'Account top-up';
        $currencyCode = $this->getCurrency() ?: 'BRL';

        $item = [
            'id' => (string) $this->getTransactionId(),
            'title' => $description,
            'quantity' => 1,
            'unit_price' => (float) $this->getAmount(),
            'description' => $description,
        ];

        if ($currencyCode) {
            $item['currency_id'] = $currencyCode;
        }

        $data = [
            'items' => [$item],
            'external_reference' => $this->getTransactionId(),
            'notification_url' => $this->getNotifyUrl(),
            'metadata' => [
                'transaction_id' => (string) $this->getTransactionId(),
            ],
        ];

        $successUrl = $this->getReturnUrl();
        $cancelUrl = $this->getCancelUrl();

        $successUrlValid = $successUrl && filter_var($successUrl, FILTER_VALIDATE_URL);
        $cancelUrlValid = $cancelUrl && filter_var($cancelUrl, FILTER_VALIDATE_URL);

        if ($successUrlValid || $cancelUrlValid) {
            $data['back_urls'] = [];

            if ($successUrlValid) {
                $data['back_urls']['success'] = $successUrl;
            }

            if ($cancelUrlValid) {
                $data['back_urls']['failure'] = $cancelUrl;
                $data['back_urls']['pending'] = $successUrl;
            }

            if ($successUrlValid) {
                $successHost = parse_url($successUrl, PHP_URL_HOST);
                $successScheme = parse_url($successUrl, PHP_URL_SCHEME);

                if ($successScheme === 'https' && !in_array($successHost, ['localhost', '127.0.0.1'])) {
                    $data['auto_return'] = 'approved';
                }
            }
        }

        if ($email = $this->getParameter('email')) {
            $data['payer'] = ['email' => $email];
        }

        return $data;
    }

    /**
     * @param array $data
     * @return ResponseInterface
     */
    public function sendData($data)
    {
        $key = $this->getKey();
        if (!$key) {
            throw new InvalidRequestException('Key must be a non-empty string');
        }

        try {
            $response = $this->requestJson('POST', '/checkout/preferences', $data);
            $this->assertSuccessfulApiResponse($response, 'Mercado Pago preference creation');
            $responseData = $response['data'];

            if (empty($responseData['init_point']) && empty($responseData['sandbox_init_point'])) {
                throw new InvalidRequestException('init_point not returned by MercadoPago');
            }

            $responseData['transactionId'] = $this->getTransactionId();
            $responseData['testMode'] = $this->getTestMode();

            return $this->response = new PurchaseResponse($this, $responseData);
        } catch (Throwable $e) {
            throw new InvalidRequestException('MercadoPago unexpected error: ' . $e->getMessage());
        }
    }
}
