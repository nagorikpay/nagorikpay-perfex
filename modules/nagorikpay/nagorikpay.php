<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: NagorikPay Payment Gateway
Description: Accept bKash, Nagad, Rocket, Upay and bank payments on Perfex CRM invoices via NagorikPay.
Version: 1.0.0
Requires at least: 2.3.*
Author: NagorikPay
Author URI: https://nagorikpay.com
*/

register_payment_gateway('nagorikpay_gateway', 'nagorikpay');
