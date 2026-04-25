@php
    $settings = $gateway ? $gateway->getSettings() : [];

    $settings = array_merge([
        'key' => '',
        'secret' => '',
        'currency' => 'BRL',
        'testMode' => false,
    ], $settings);

    $testMode = filter_var(request()->input('settings__testMode', $settings['testMode']), FILTER_VALIDATE_BOOLEAN);
@endphp

<x-forms.field>
    <x-forms.label for="settings__key" required>{{ trans('mp-messages.admin.key') }}:</x-forms.label>
    <x-fields.input name="settings__key" id="settings__key" type="password"
        value="{{ request()->input('settings__key', $settings['key']) }}"
        placeholder="{{ trans('mp-messages.admin.key') }}" required />
</x-forms.field>

<x-forms.field>
    <x-forms.label for="settings__secret" required>{{ trans('mp-messages.admin.secret') }}:</x-forms.label>
    <x-fields.input name="settings__secret" id="settings__secret" type="password"
        value="{{ request()->input('settings__secret', $settings['secret']) }}"
        placeholder="{{ trans('mp-messages.admin.secret') }}" required />
</x-forms.field>

<x-forms.field>
    <x-forms.label for="settings__currency" required>{{ trans('mp-messages.admin.currency') }}:</x-forms.label>
    <x-fields.input name="settings__currency" id="settings__currency" type="text"
        value="{{ request()->input('settings__currency', $settings['currency']) }}"
        placeholder="BRL" required />
</x-forms.field>

<x-forms.field>
    <x-forms.label for="settings__testMode">{{ trans('mp-messages.admin.test_mode') }}:</x-forms.label>
    <x-fields.toggle name="settings__testMode" id="settings__testMode"
        checked="{{ $testMode }}" />
</x-forms.field>

<x-alert type="info" withClose="false" class="mb-0">
    {!! trans('mp-messages.setup') !!}
</x-alert>

<x-button
    href="https://www.mercadopago.com.br/developers/en/docs/subscriptions/additional-content/your-integrations/credentials"
    target="_blank">
    {{ trans('mp-messages.button') }}
</x-button>
