<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Nagorikpay extends App_Controller
{
    /**
     * Webhook handler: /nagorikpay/webhook
     *
     * The payment is only recorded after (1) the HMAC signature checks out,
     * (2) the transaction is verified server-to-server with NagorikPay, and
     * (3) the metadata invoice reference and paid BDT amount match. Invoices
     * that are already fully paid are never processed twice.
     */
    public function webhook()
    {
        $gateway = $this->gateways_model->get('nagorikpay');

        $secret = $gateway ? $this->gateways_model->get_setting('webhook_secret', 'nagorikpay') : '';
        if (!$secret && $gateway) {
            $secret = $this->gateways_model->get_setting('api_key', 'nagorikpay');
        }

        $rawBody   = file_get_contents('php://input');
        $timestamp = $this->input->get_request_header('X-NagorikPay-Timestamp', true);
        $signature = $this->input->get_request_header('X-NagorikPay-Signature', true);

        if (!$secret || !$timestamp || !$signature || abs(time() - (int)$timestamp) > 300) {
            $this->respond(401, 'Invalid signature');
            return;
        }

        $expected = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . $rawBody, $secret);
        if (!hash_equals($expected, $signature)) {
            $this->respond(401, 'Invalid signature');
            return;
        }

        $transactionId = $this->input->post('transactionId', true);
        if (!$transactionId) {
            $this->respond(422, 'Missing transactionId');
            return;
        }

        $this->load->library('nagorikpay/nagorikpay_gateway', [], 'nagorikpay_gateway');
        $verify = $this->nagorikpay_gateway->apiPost(
            Nagorikpay_gateway::VERIFY_URL,
            ['transaction_id' => $transactionId]
        );
        $data = isset($verify['data']) && is_array($verify['data']) ? $verify['data'] : [];

        if (($verify['status'] ?? '') !== 'success' || strtolower($data['status'] ?? '') !== 'completed') {
            $this->respond(200, 'Payment not completed');
            return;
        }

        $metadata = [];
        if (isset($data['metadata'])) {
            $metadata = is_array($data['metadata']) ? $data['metadata'] : (array)json_decode($data['metadata'], true);
        }

        $invoiceId   = isset($metadata['invoice_id']) ? (int)$metadata['invoice_id'] : 0;
        $amount      = isset($metadata['amount']) ? (float)$metadata['amount'] : 0;
        $expectedBdt = isset($metadata['amount_bdt']) ? (float)$metadata['amount_bdt'] : 0;
        $paidBdt     = isset($data['amount']) ? (float)$data['amount'] : 0;

        if ($invoiceId <= 0 || $amount <= 0 || $expectedBdt <= 0 || $paidBdt + 0.01 < $expectedBdt) {
            $this->respond(200, 'Invoice or amount mismatch');
            return;
        }

        $this->load->model('invoices_model');
        $invoice = $this->invoices_model->get($invoiceId);

        if (!$invoice) {
            $this->respond(404, 'Invoice not found');
            return;
        }

        // Idempotent: skip invoices that are already fully paid, and skip a
        // transaction that was already recorded for this invoice.
        if ((int)$invoice->status === Invoices_model::STATUS_PAID) {
            $this->respond(200, 'Already processed');
            return;
        }

        $existing = $this->db->where('invoiceid', $invoiceId)
            ->where('transactionid', $transactionId)
            ->get(db_prefix() . 'invoicepaymentrecords')
            ->row();
        if ($existing) {
            $this->respond(200, 'Already processed');
            return;
        }

        $this->load->model('payments_model');
        $this->payments_model->add([
            'invoiceid'     => $invoiceId,
            'amount'        => $amount,
            'paymentmethod' => 'nagorikpay',
            'transactionid' => $transactionId,
            'date'          => date('Y-m-d'),
            'note'          => 'NagorikPay payment completed'
                . (isset($data['payment_method']) ? ' via ' . $data['payment_method'] : '')
                . '. Amount: BDT ' . number_format($paidBdt, 2),
        ]);

        $this->respond(200, 'OK');
    }

    private function respond($code, $message)
    {
        $this->output
            ->set_status_header($code)
            ->set_content_type('application/json')
            ->set_output(json_encode(['message' => $message]));
    }
}
