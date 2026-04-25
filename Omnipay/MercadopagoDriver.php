<?php

namespace Flute\Modules\Mercadopago\Omnipay;

use Flute\Core\Modules\Payments\Drivers\AbstractOmnipayDriver;

class MercadopagoDriver extends AbstractOmnipayDriver
{
    public ?string $adapter = 'Mercadopago';

    public ?string $name = 'MercadoPago';

    public ?string $settingsView = 'flute-mercadopago::settings';

    public function getValidationRules(): array
    {
        return [
            'settings__key' => ['required', 'string', 'max-str-len:255'],
            'settings__secret' => ['required', 'string', 'max-str-len:255'],
            'settings__currency' => ['required', 'string', 'min-str-len:3', 'max-str-len:3'],
            'settings__testMode' => ['sometimes', 'boolean'],
        ];
    }
}
