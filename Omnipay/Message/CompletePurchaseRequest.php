<?php

namespace Omnipay\Mercadopago\Message;

use JsonException;
use Omnipay\Common\Exception\InvalidResponseException;
use Throwable;

class CompletePurchaseRequest extends AbstractRequest
{
    private const RETRY_COUNT = 3;

    private const RETRY_DELAY_MS = 500;

    public function getData(): array
    {
        $this->validate('key', 'secret');

        $payload = $this->decodePayload();
        $id = $this->resolveNotificationId($payload);
        $signatureId = $this->resolveSignatureId();
        $topic = $this->resolveTopic($payload);

        if (!$id) {
            throw new InvalidResponseException('Payment ID not found in Mercado Pago notification');
        }

        $this->verifySignature($signatureId);

        try {
            if ($topic === 'merchant_order') {
                $orderResponse = $this->requestJson('GET', '/merchant_orders/' . rawurlencode((string) $id));
                $this->assertSuccessfulApiResponse($orderResponse, 'Mercado Pago merchant order fetch');
                $orderData = $orderResponse['data'];
                $payments = $orderData['payments'] ?? [];
                $approvedPaymentId = null;

                foreach ($payments as $p) {
                    if (( $p['status'] ?? '' ) === 'approved' && isset($p['id'])) {
                        $approvedPaymentId = (string) $p['id'];

                        break;
                    }
                }

                if (!$approvedPaymentId) {
                    return $orderData
                    + [
                        'status' => $orderData['status'] ?? 'in_process',
                        'merchant_order_id' => $id,
                    ];
                }

                $id = $approvedPaymentId;
            }

            $paymentData = null;
            for ($i = 0; $i < self::RETRY_COUNT; $i++) {
                $paymentResponse = $this->requestJson('GET', '/v1/payments/' . rawurlencode((string) $id));
                $status = (int) $paymentResponse['status'];

                if ($status >= 200 && $status < 300) {
                    $paymentData = $paymentResponse['data'];
                    break;
                }

                if ($status === 404) {
                    usleep(self::RETRY_DELAY_MS * 1000);

                    continue;
                }

                $this->assertSuccessfulApiResponse($paymentResponse, 'Mercado Pago payment fetch');
            }

            if (!$paymentData) {
                return [
                    'id' => $id,
                    'status' => 'in_process',
                    'merchant_order_id' => $topic === 'merchant_order' ? $id : null,
                ];
            }

            return $paymentData;
        } catch (Throwable $e) {
            throw new InvalidResponseException('Failed to fetch payment data: ' . $e->getMessage());
        }
    }

    public function sendData($data)
    {
        return $this->response = new CompletePurchaseResponse($this, $data);
    }

    /**
     * @return array<string,mixed>
     */
    private function decodePayload(): array
    {
        $rawBody = $this->httpRequest->getContent() ?: '';
        if ($rawBody === '') {
            return [];
        }

        try {
            $payload = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidResponseException('Invalid Mercado Pago webhook JSON: ' . $e->getMessage());
        }

        return is_array($payload) ? $payload : [];
    }

    private function resolveNotificationId(array $payload): ?string
    {
        $id = $this->httpRequest->query->get('data.id');
        if (!$id) {
            $id = $this->httpRequest->query->get('data_id');
        }
        if (!$id) {
            $id = $this->httpRequest->query->get('id');
        }
        if (!$id) {
            $id = $payload['data']['id'] ?? null;
        }
        if (!$id) {
            $id = $payload['id'] ?? null;
        }

        if (!$id && !empty($payload['resource']) && is_string($payload['resource'])) {
            if (preg_match('~/(\d+)(?:\?.*)?$~', $payload['resource'], $matches)) {
                $id = $matches[1];
            }
        }

        return $id === null || $id === '' ? null : (string) $id;
    }

    private function resolveSignatureId(): ?string
    {
        $id = $this->httpRequest->query->get('data.id') ?: $this->httpRequest->query->get(
                'data_id',
            ) ?: $this->httpRequest->query->get('id');
        if ($id === null || $id === '') {
            return null;
        }

        $id = (string) $id;

        return ctype_alnum($id) ? strtolower($id) : $id;
    }

    private function resolveTopic(array $payload): string
    {
        $topic = $this->httpRequest->query->get('topic');
        if (!$topic) {
            $topic = $this->httpRequest->query->get('type');
        }
        if (!$topic) {
            $topic = $payload['topic'] ?? null;
        }
        if (!$topic) {
            $topic = $payload['type'] ?? null;
        }

        return $topic === null || $topic === '' ? 'payment' : (string) $topic;
    }

    private function verifySignature(?string $id): void
    {
        $secretRaw = $this->getSecret();
        if (!$secretRaw) {
            throw new InvalidResponseException('Mercado Pago webhook secret is not configured');
        }

        $signatureHeader = (string) $this->httpRequest->headers->get('x-signature', '');
        $requestId = (string) $this->httpRequest->headers->get('x-request-id', '');
        if ($signatureHeader === '' || $requestId === '') {
            throw new InvalidResponseException('Missing Mercado Pago webhook signature');
        }

        $parts = [];
        foreach (array_map('trim', explode(',', $signatureHeader)) as $part) {
            if (!str_contains($part, '=')) {
                continue;
            }

            [$key, $value] = explode('=', $part, 2);
            $parts[$key] = $value;
        }

        $ts = isset($parts['ts']) ? (int) $parts['ts'] : 0;
        $v1 = $parts['v1'] ?? '';
        if (!$ts || $v1 === '') {
            throw new InvalidResponseException('Invalid Mercado Pago signature format');
        }

        if (abs(time() - $ts) > 300) {
            throw new InvalidResponseException('Mercado Pago signature timestamp too old');
        }

        $manifest = '';
        if ($id !== null) {
            $manifest .= "id:{$id};";
        }
        $manifest .= "request-id:{$requestId};ts:{$ts};";

        $expected = hash_hmac('sha256', $manifest, $secretRaw);
        if (!hash_equals($expected, $v1)) {
            throw new InvalidResponseException('Invalid Mercado Pago webhook signature');
        }
    }
}
