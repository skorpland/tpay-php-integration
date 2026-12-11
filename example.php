<?php

require 'Tpay.php';

// Primary fields (Mandatory)
// Get your Merchant ID & API Secret from https://21t.cc/payment-gateway/apis/apikey
$merchant_id = 'YOUR_MERCHANT_KEY_ID';
$merchant_token = ''; // Optional: API Bearer Token / IPN Secret for server-signed checkout token
$order_id = 'ORD_' . time();
$item_name = 'First Item Name';
$amount = 100;
$currency = 'INR';

// URLs (Optional)
$return_url = 'https://example.com/success';
$cancel_url = 'https://example.com/cancel';
$notify_url = 'https://example.com/ipn_url';
$image_url = 'https://api.21t.cc/logo.png';

// Additional customer & UI options (Optional)
$name = 'Customer Name';
$email = 'customer@example.com';
$contact = '+911234567890';
$upi_only = 0; // 1 for UPI-only checkout, 0 to show all enabled methods
$theme = '#F58220'; // Checkout theme hex color, e.g. #F58220
$notes = '{}'; // JSON metadata string
$test_mode = 0; // 1 for Test Mode, 0 for Live Mode

$order = new Order();
$order->setMerchantId($merchant_id)
    ->setItemName($item_name)
    ->setCustomerName($name)
    ->setCustomerEmail($email)
    ->setCustomerContact($contact)
    ->setUpiOnly($upi_only)
    ->setTheme($theme)
    ->setNotes($notes)
    ->setOrderId($order_id);

$amountIns = new Amount();
$amountIns->setTotal($amount)
    ->setTestMode($test_mode)
    ->setCurrencyCode($currency);

$trans = new Transaction();
$trans->setAmount($amountIns);

$urls = new RedirectUrls();
$urls->setReturnUrl($return_url)
    ->setNotifyUrl($notify_url)
    ->setImageUrl($image_url)
    ->setCancelUrl($cancel_url);

$payment = new Payment();
$payment->setCredentials([
    'merchant_id' => $merchant_id,
    'secret'      => $merchant_token,
])
    ->setRedirectUrls($urls)
    ->setOrder($order)
    ->setTransaction($trans);

try {
    $payment->create();
    // Redirects to Tpay checkout automatically
} catch (\Exception $ex) {
    echo htmlspecialchars($ex->getMessage(), ENT_QUOTES, 'UTF-8');
    exit;
}
