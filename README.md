<p align="center"><img src="https://raw.githubusercontent.com/nagorikpay/nagorikpay/main/assets/logo.png" alt="NagorikPay" width="340" /></p>

# NagorikPay Perfex CRM Module

Accept payments on Perfex CRM invoices through [NagorikPay](https://nagorikpay.com) — bKash, Nagad, Rocket, Upay and bank.

## Requirements

- Perfex CRM 2.3 or later
- A NagorikPay merchant account and brand API key

## Installation

1. Upload the `modules/nagorikpay` folder from this repository to the `modules/` folder of your Perfex CRM installation, so the module lives at `modules/nagorikpay/`.
2. In Perfex Admin, go to **Setup > Modules**, find **NagorikPay Payment Gateway**, and click **Activate**.
3. Go to **Setup > Settings > Payment Gateways** and open **NagorikPay**.

## Configuration

| Field | Description |
| --- | --- |
| API Key | Your NagorikPay brand API key (stored encrypted) |
| Webhook Secret | Webhook signing secret from NagorikPay (leave empty to sign with the API key) |
| Currency Rate to BDT | Conversion rate used when the invoice currency is not BDT (e.g. `110` for USD) |
| Currencies | Invoice currencies the gateway is offered for (default `BDT,USD`) |
| Active | Enable/disable the gateway |

## How it works

- The client opens an invoice, chooses NagorikPay, and is redirected to the NagorikPay payment page to pay with bKash, Nagad, Rocket, Upay or bank.
- NagorikPay sends a signed webhook to `nagorikpay/webhook` on your Perfex installation.
- The module verifies the webhook HMAC signature, verifies the transaction server-to-server with NagorikPay, and checks that the invoice reference and paid BDT amount match before recording the payment on the invoice. Already-paid invoices and duplicate transactions are never processed twice.

## Support

- Website: https://nagorikpay.com
- Email: support@nagorikpay.com
- Developer docs: https://nagorikpay.com/developers
