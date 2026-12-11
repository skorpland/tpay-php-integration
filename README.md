# PHP integration for Tpay Payment Gateway

Lightweight PHP integration kit and sample scripts for Tpay Payment Gateway (`https://api.21t.cc/`).

## Prerequisites

- PHP 7.4 or later (PHP 8.x supported)
- `php-curl` and `php-json` extensions enabled

## Included Files

- `Tpay.php` — Core SDK classes (`Payment`, `Order`, `Amount`, `Transaction`, `RedirectUrls`) configured for `https://api.21t.cc/`
- `example.php` — Sample PHP script to initiate a checkout payment
- `example.html` — Sample HTML POST form to `https://api.21t.cc/payment-form`
- `example-js-samepage-checkout.html` — Same-page JS checkout modal sample

## Get Your API Credentials

Obtain your **Merchant ID / Key ID** and **API / IPN Secret** from:
https://21t.cc/payment-gateway/apis/apikey

## Quick Start

1. Upload `Tpay.php` to your project and include it:
   ```php
   require 'Tpay.php';
   ```
2. Open `example.php` and set:
   - `$merchant_id` — Your Merchant Key ID from https://21t.cc/payment-gateway/apis/apikey
   - `$merchant_token` — Optional API Bearer Token / IPN Secret for server-signed checkout tokens
   - `$return_url`, `$cancel_url`, and `$notify_url` — Your callback and IPN endpoints
   - `$test_mode` — `1` for Test Mode, `0` for Live Mode
3. Run `example.php` or open it in your browser to redirect to Tpay Checkout.
4. On your `notify_url` / `return_url` handler, verify the received `tpay_signature` before marking orders paid.

## Support

Visit [https://support.21t.cc](https://support.21t.cc) or [https://21t.cc](https://21t.cc) for documentation and support.
