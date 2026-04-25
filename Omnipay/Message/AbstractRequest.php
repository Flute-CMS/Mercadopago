<?php

namespace Omnipay\Mercadopago\Message;

use JsonException;
use Omnipay\Common\Exception\InvalidResponseException;
use Omnipay\Common\Message\AbstractRequest as OmnipayRequest;
use Omnipay\Mercadopago\Traits\Parametrable;
use Psr\Http\Message\ResponseInterface;

abstract class AbstractRequest extends OmnipayRequest
{
    use Parametrable;

    /**
     * MercadoPago base API endpoint.
     */
    protected string $endpointBase = 'https://api.mercadopago.com';

    protected function getEndpoint(string $path = ''): string
    {
        return rtrim($this->endpointBase, '/') . '/' . ltrim($path, '/');
    }

    /**
     * @return array{status:int, data:array<string,mixed>, body:string}
     */
    protected function requestJson(string $method, string $path, ?array $payload = null): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->getKey(),
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ];

        $body = null;
        if ($payload !== null) {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        $response = $this->httpClient->request($method, $this->getEndpoint($path), $headers, $body);
        $status = $this->getStatusCode($response);
        $contents = (string) $response->getBody();
        $data = $this->decodeJson($contents);

        return [
            'status' => $status,
            'data' => $data,
            'body' => $contents,
        ];
    }

    /**
     * @return array<string,mixed>
     */
    protected function decodeJson(string $contents): array
    {
        if ($contents === '') {
            return [];
        }

        try {
            $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidResponseException('Mercado Pago returned invalid JSON: ' . $e->getMessage());
        }

        return is_array($decoded) ? $decoded : [];
    }

    protected function assertSuccessfulApiResponse(array $response, string $context): void
    {
        $status = (int) ( $response['status'] ?? 0 );
        if ($status >= 200 && $status < 300) {
            return;
        }

        $message = $response['data']['message'] ?? $response['body'] ?? 'Unknown error';
        throw new InvalidResponseException($context . ' failed with HTTP ' . $status . ': ' . (string) $message);
    }

    private function getStatusCode($response): int
    {
        if ($response instanceof ResponseInterface) {
            return $response->getStatusCode();
        }

        if (method_exists($response, 'getStatusCode')) {
            return (int) $response->getStatusCode();
        }

        return 0;
    }
}
