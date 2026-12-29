<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Nagorikpay_gateway extends App_gateway
{
    const CREATE_URL = 'https://secure-pay.nagorikpay.com/api/payment/create';
    const VERIFY_URL = 'https://api.nagorikpay.com/api/transaction/verify';

    public function __construct()
    {
        /**
         * Call App_gateway __construct function
         */
        parent::__construct();

        /**
         * REQUIRED
         * Gateway unique id
         */
        $this->setId('nagorikpay');

        /**
         * REQUIRED
         * Gateway name
         */
        $this->setName('NagorikPay');

        /**
         * Gateway settings
         */
        $this->setSettings([
            [
                'name'             => 'api_key',
                'label'            => 'API Key',
                'type'             => 'input',
                'encrypted'        => true,
                'input_attributes' => ['autocomplete' => 'off'],
            ],
            [
                'name'             => 'webhook_secret',
                'label'            => 'Webhook Secret (leave empty to sign with the API key)',
                'type'             => 'input',
                'encrypted'        => true,
                'input_attributes' => ['autocomplete' => 'off'],
            ],
            [
                'name'  => 'currency_rate',
                'label' => 'Currency Rate to BDT (used when the invoice currency is not BDT, e.g. 110 for USD)',
                'type'  => 'input',
                'value' => '110',
            ],
            [
                'name'             => 'currencies',
                'label'            => 'settings_paymentmethod_currencies',
                'default_value'    => 'BDT,USD',
            ],
            [
                'name'          => 'description_dashboard',
                'label'         => 'settings_paymentmethod_description',
                'type'          => 'textarea',
                'default_value' => 'Pay with bKash, Nagad, Rocket, Upay or bank via NagorikPay.',
            ],
            [
                'name'          => 'description_invoice',
                'label'         => 'settings_paymentmethod_description_invoice',
                'type'          => 'textarea',
                'default_value' => 'Pay with bKash, Nagad, Rocket, Upay or bank via NagorikPay.',
            ],
            [
                'name'          => 'active',
                'type'          => 'yes_no',
                'default_value' => 1,
                'label'         => 'settings_paymentmethod_active',
            ],
            [
                'name'          => 'default_selected',
                'type'          => 'yes_no',
                'default_value' => 0,
                'label'         => 'settings_paymentmethod_default_selected',
            ],
        ]);

        hooks()->add_filter('before_render_payment_gateway_settings', [$this, 'initMode']);
    }

    public function initMode($gateway)
    {
        return $gateway;
    }

    /**
     * Create a NagorikPay payment for the invoice and redirect the client
     * to the NagorikPay payment page.
     *
     * @param array $data Invoice payment data from Perfex
     */
    public function process_payment($data)
    {
        $invoice   = $data['invoice'];
        $amount    = (float)$data['amount'];
        $amountBdt = $this->amountBdt($amount, $invoice->currency_name);

        $this->ci->load->model('clients_model');
        $contact = $this->ci->clients_model->get_contact(get_primary_contact_user_id($invoice->clientid));

        $payload = [
            'cus_name'    => $contact ? trim($contact->firstname . ' ' . $contact->lastname) : $invoice->client->company,
            'cus_email'   => $contact ? $contact->email : '',
            'amount'      => round($amountBdt, 2),
            'success_url' => site_url('invoice/' . $invoice->id . '/' . $invoice->hash),
            'cancel_url'  => site_url('invoice/' . $invoice->id . '/' . $invoice->hash),
            'webhook_url' => site_url('nagorikpay/webhook'),
            'metadata'    => [
                'invoice_id' => (int)$invoice->id,
                'amount'     => round($amount, 2),
                'amount_bdt' => round($amountBdt, 2),
            ],
        ];

        $result = $this->apiPost(self::CREATE_URL, $payload);

        if (!empty($result['payment_url'])) {
            redirect($result['payment_url']);
        }

        set_alert('danger', 'NagorikPay payment could not be created. Please try again.');
        redirect(site_url('invoice/' . $invoice->id . '/' . $invoice->hash));
    }

    public function amountBdt($amount, $currencyName)
    {
        if (strtoupper($currencyName) === 'BDT') {
            return (float)$amount;
        }
        $rate = (float)$this->getSetting('currency_rate');
        return $rate > 0 ? (float)$amount * $rate : (float)$amount;
    }

    public function apiPost($url, $payload)
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'API-KEY: ' . $this->getSetting('api_key'),
            ],
        ]);
        $response = curl_exec($ch);
        curl_close($ch);

        $decoded = json_decode($response, true);
        return is_array($decoded) ? $decoded : [];
    }
}
