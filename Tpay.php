<?php

#[\AllowDynamicProperties]
class Connections
{
    public $lastHttpCode = 0;

    public function __construct()
    {
        if (!defined('BASE_URL')) {
            define('BASE_URL', 'https://api.21t.cc/');
        }
    }

    public function execute(
        $URL,
        $ArrayPostParameters,
        $HTTPRequestType = 'POST',
        $HTTPAuth = false,
        $HTTPAuthUsername = '',
        $HTTPAuthPassword = '',
        $ConnectTimeOutSeconds = 30,
        $ReturnHeaders = false,
        $Headers = []
    ) {
        $PostParameters = is_array($ArrayPostParameters)
            ? http_build_query($ArrayPostParameters)
            : (string) $ArrayPostParameters;

        $CurlHandler = curl_init();
        curl_setopt($CurlHandler, CURLOPT_URL, $URL);

        if (strtoupper((string) $HTTPRequestType) === 'GET') {
            curl_setopt($CurlHandler, CURLOPT_HTTPGET, true);
        } else {
            curl_setopt($CurlHandler, CURLOPT_POST, true);
            curl_setopt($CurlHandler, CURLOPT_POSTFIELDS, $PostParameters);
        }

        curl_setopt($CurlHandler, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($CurlHandler, CURLOPT_CONNECTTIMEOUT, $ConnectTimeOutSeconds);
        curl_setopt($CurlHandler, CURLOPT_TIMEOUT, $ConnectTimeOutSeconds);
        curl_setopt($CurlHandler, CURLOPT_USERAGENT, 'Tpay-PHP-SDK/2.0');
        curl_setopt($CurlHandler, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($CurlHandler, CURLOPT_SSL_VERIFYHOST, 2);
        @curl_setopt($CurlHandler, CURLOPT_FOLLOWLOCATION, true);
        @curl_setopt($CurlHandler, CURLOPT_MAXREDIRS, 5);
        curl_setopt($CurlHandler, CURLOPT_HEADER, (bool) $ReturnHeaders);

        if (!empty($Headers)) {
            curl_setopt($CurlHandler, CURLOPT_HTTPHEADER, $Headers);
        }

        if ($HTTPAuth === true) {
            curl_setopt($CurlHandler, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
            curl_setopt($CurlHandler, CURLOPT_USERPWD, $HTTPAuthUsername . ':' . $HTTPAuthPassword);
        }

        $result = curl_exec($CurlHandler);
        $this->lastHttpCode = (int) curl_getinfo($CurlHandler, CURLINFO_HTTP_CODE);

        if (curl_errno($CurlHandler) !== 0) {
            $err = curl_error($CurlHandler);
            curl_close($CurlHandler);
            return [false, $err];
        }

        curl_close($CurlHandler);
        return [true, $result];
    }
}

#[\AllowDynamicProperties]
class TpayModel extends Connections
{
    public $api_version = '2.0';
    public $props = [];

    public function __construct($data = null)
    {
        parent::__construct();
        $class = new \ReflectionClass($this);
        foreach ($class->getMethods() as $method) {
            if (!in_array($method->name, $this->props, true)) {
                $this->props[] = $method->name;
            }
        }
    }
}

class Payment extends TpayModel
{
    public $order;
    public $transaction;
    public $redirectUrls;
    public $credentials = [];
    public $approvedUrl;

    public function setOrder($order)
    {
        $this->order = $order;
        return $this;
    }

    public function getOrder()
    {
        return $this->order;
    }

    public function setTransaction($transaction)
    {
        $this->transaction = $transaction;
        return $this;
    }

    public function getTransaction()
    {
        return $this->transaction;
    }

    public function setRedirectUrls($redirectUrls)
    {
        $this->redirectUrls = $redirectUrls;
        return $this;
    }

    public function getRedirectUrls()
    {
        return $this->redirectUrls;
    }

    public function setCredentials($credentials)
    {
        $this->credentials = is_array($credentials) ? $credentials : [];
        return $this;
    }

    public function getCredentials()
    {
        return $this->credentials ?? [];
    }

    public function setApprovedUrl($url)
    {
        $this->approvedUrl = $url;
        return $this;
    }

    public function getApprovedUrl()
    {
        return $this->approvedUrl;
    }

    public function create($autoRedirect = true)
    {
        $creds = $this->getCredentials();
        $merchantId = trim((string) ($creds['merchant_id'] ?? ($creds['key_id'] ?? '')));
        if ($merchantId === '' && $this->order) {
            $merchantId = trim((string) ($this->order->getMerchantId() ?? ''));
        }
        if ($merchantId === '') {
            throw new \InvalidArgumentException('Tpay credentials must contain merchant_id.');
        }

        $secret = trim((string) ($creds['secret'] ?? ($creds['merchant_token'] ?? ($creds['client_secret'] ?? ''))));
        $approveUrl = $this->buildCheckoutUrl($merchantId, $secret);
        $this->setApprovedUrl($approveUrl);

        if ($autoRedirect) {
            if (!headers_sent()) {
                header('Location: ' . $approveUrl);
                exit;
            }
            $escaped = htmlspecialchars($approveUrl, ENT_QUOTES, 'UTF-8');
            echo '<script>window.location.href="' . $escaped . '";</script>';
            echo '<noscript><meta http-equiv="refresh" content="0;url=' . $escaped . '"></noscript>';
            exit;
        }

        return $approveUrl;
    }

    private function buildCheckoutUrl(string $merchantId, string $secret = ''): string
    {
        $trans = $this->getTransaction();
        $order = $this->getOrder();
        $redirectUrls = $this->getRedirectUrls();

        if (!$order || !$trans || empty($trans->amount)) {
            throw new \InvalidArgumentException('Order and Transaction with Amount are required.');
        }

        $amount = $trans->amount->getTotal();
        $currency = strtoupper(trim((string) ($trans->amount->getCurrencyCode() ?: 'INR')));
        $orderId = trim((string) ($order->getOrderId() ?: ('ORD_' . time())));
        $notifyUrl = $redirectUrls ? $redirectUrls->getNotifyUrl() : null;
        $returnUrl = $redirectUrls ? $redirectUrls->getReturnUrl() : null;
        $cancelUrl = $redirectUrls ? $redirectUrls->getCancelUrl() : null;
        $imageUrl = $redirectUrls ? $redirectUrls->getImageUrl() : null;

        $req = [
            'merchant_id'  => $merchantId,
            'merchantname' => $order->getMerchantname(),
            'item_name'    => $order->getItemName(),
            'order_id'     => $orderId,
            'name'         => $order->getCustomerName(),
            'email'        => $order->getCustomerEmail() ?: $order->getEmail(),
            'contact'      => $order->getCustomerContact() ?: $order->getPhone(),
            'notes'        => $order->getNotes(),
            'amount'       => $amount,
            'test_mode'    => $trans->amount->getTestMode() ?? 0,
            'currency'     => $currency,
            'coins'        => $trans->amount->getCoins(),
            'upi_only'     => $order->getUpiOnly(),
            'theme'        => $order->getTheme(),
            'return_url'   => $returnUrl,
            'cancel_url'   => $cancelUrl,
            'notify_url'   => $notifyUrl,
            'image_url'    => $imageUrl,
        ];

        $req = array_filter($req, static fn($v) => $v !== null && $v !== '');

        // Optionally register signed order server-side via /api/v1/orders when secret is provided
        if ($secret !== '') {
            $orderPayload = json_encode(array_filter([
                'order_id'   => $orderId,
                'amount'     => $amount,
                'currency'   => $currency,
                'item_name'  => $req['item_name'] ?? null,
                'name'       => $req['name'] ?? null,
                'email'      => $req['email'] ?? null,
                'contact'    => $req['contact'] ?? null,
                'return_url' => $returnUrl,
                'cancel_url' => $cancelUrl,
                'notify_url' => $notifyUrl,
                'notes'      => $req['notes'] ?? null,
            ], static fn($v) => $v !== null && $v !== ''));

            [$ok, $body] = $this->execute(
                rtrim((string) BASE_URL, '/') . '/api/v1/orders',
                $orderPayload,
                'POST',
                true,
                $merchantId,
                $secret,
                20,
                false,
                ['Content-Type: application/json']
            );

            if ($ok && is_string($body)) {
                $decoded = json_decode($body, true);
                if (is_array($decoded) && !empty($decoded['checkout_token'])) {
                    $req['checkout_token'] = $decoded['checkout_token'];
                } elseif (is_array($decoded) && !empty($decoded['error']['description'])) {
                    throw new \RuntimeException('Tpay API Error: ' . $decoded['error']['description']);
                }
            }
        }

        return rtrim((string) BASE_URL, '/') . '/payment-form?' . http_build_query($req);
    }
}

class Order extends TpayModel
{
    public $service_provider;
    public $merchant_id;
    public $merchantname;
    public $item_name;
    public $name;
    public $email;
    public $contact;
    public $upi_only;
    public $theme;
    public $notes;
    public $order_id;
    public $hash;
    public $firstname;
    public $lastname;
    public $phone;
    public $address1;
    public $address2;
    public $city;
    public $state;
    public $postal_code;
    public $country;
    public $ship_name;
    public $ship_address;
    public $ship_zipcode;
    public $ship_city;
    public $ship_state;
    public $ship_country;
    public $ship_phone;
    public $custom;
    public $custom_json;
    public $request_email_guestcheckout;
    public $guest_email_required;
    public $no_note;
    public $udf1;
    public $udf2;
    public $udf3;
    public $udf4;
    public $udf5;
    public $debug;
    public $debug_merchantkeys;

    public function setServiceProvider($method)
    {
        $this->service_provider = $method;
        return $this;
    }

    public function getServiceProvider()
    {
        return $this->service_provider ?? null;
    }

    public function setMerchantId($merchant_id)
    {
        $this->merchant_id = $merchant_id;
        return $this;
    }

    public function getMerchantId()
    {
        return $this->merchant_id ?? null;
    }

    public function setMerchantname($merchantname)
    {
        $this->merchantname = $merchantname;
        return $this;
    }

    public function getMerchantname()
    {
        return $this->merchantname ?? null;
    }

    public function setItemName($item_name)
    {
        $this->item_name = $item_name;
        return $this;
    }

    public function getItemName()
    {
        return $this->item_name ?? null;
    }

    public function setCustomerName($name)
    {
        $this->name = $name;
        return $this;
    }

    public function getCustomerName()
    {
        return $this->name ?? null;
    }

    public function setCustomerEmail($email)
    {
        $this->email = $email;
        return $this;
    }

    public function getCustomerEmail()
    {
        return $this->email ?? null;
    }

    public function setCustomerContact($contact)
    {
        $this->contact = $contact;
        return $this;
    }

    public function getCustomerContact()
    {
        return $this->contact ?? null;
    }

    public function setUpiOnly($upi_only)
    {
        $this->upi_only = $upi_only;
        return $this;
    }

    public function getUpiOnly()
    {
        return $this->upi_only ?? null;
    }

    public function setTheme($theme)
    {
        $this->theme = $theme;
        return $this;
    }

    public function getTheme()
    {
        return $this->theme ?? null;
    }

    public function setNotes($notes)
    {
        $this->notes = $notes;
        return $this;
    }

    public function getNotes()
    {
        return $this->notes ?? null;
    }

    public function setOrderId($order_id)
    {
        $this->order_id = $order_id;
        return $this;
    }

    public function getOrderId()
    {
        return $this->order_id ?? null;
    }

    public function setHash($hash)
    {
        $this->hash = $hash;
        return $this;
    }

    public function getHash()
    {
        return $this->hash ?? null;
    }

    public function setFirstname($firstname)
    {
        $this->firstname = $firstname;
        return $this;
    }

    public function getFirstname()
    {
        return $this->firstname ?? null;
    }

    public function setLastname($lastname)
    {
        $this->lastname = $lastname;
        return $this;
    }

    public function getLastname()
    {
        return $this->lastname ?? null;
    }

    public function setEmail($email)
    {
        $this->email = $email;
        return $this;
    }

    public function getEmail()
    {
        return $this->email ?? null;
    }

    public function setPhone($phone)
    {
        $this->phone = $phone;
        $this->contact = $this->contact ?? $phone;
        return $this;
    }

    public function getPhone()
    {
        return $this->phone ?? ($this->contact ?? null);
    }

    public function setAddress1($address1)
    {
        $this->address1 = $address1;
        return $this;
    }

    public function getAddress1()
    {
        return $this->address1 ?? null;
    }

    public function setAddress2($address2)
    {
        $this->address2 = $address2;
        return $this;
    }

    public function getAddress2()
    {
        return $this->address2 ?? null;
    }

    public function setCity($city)
    {
        $this->city = $city;
        return $this;
    }

    public function getCity()
    {
        return $this->city ?? null;
    }

    public function setState($state)
    {
        $this->state = $state;
        return $this;
    }

    public function getState()
    {
        return $this->state ?? null;
    }

    public function setPostalCode($postal_code)
    {
        $this->postal_code = $postal_code;
        return $this;
    }

    public function getpostalCode()
    {
        return $this->postal_code ?? null;
    }

    public function setCountry($country)
    {
        $this->country = $country;
        return $this;
    }

    public function getCountry()
    {
        return $this->country ?? null;
    }

    public function setShipName($ship_name)
    {
        $this->ship_name = $ship_name;
        return $this;
    }

    public function getShipName()
    {
        return $this->ship_name ?? null;
    }

    public function setShipAddress($ship_address)
    {
        $this->ship_address = $ship_address;
        return $this;
    }

    public function getShipAddress()
    {
        return $this->ship_address ?? null;
    }

    public function setShipZipcode($ship_zipcode)
    {
        $this->ship_zipcode = $ship_zipcode;
        return $this;
    }

    public function getShipZipcode()
    {
        return $this->ship_zipcode ?? null;
    }

    public function setShipCity($ship_city)
    {
        $this->ship_city = $ship_city;
        return $this;
    }

    public function getShipCity()
    {
        return $this->ship_city ?? null;
    }

    public function setShipState($ship_state)
    {
        $this->ship_state = $ship_state;
        return $this;
    }

    public function getShipState()
    {
        return $this->ship_state ?? null;
    }

    public function setShipCountry($ship_country)
    {
        $this->ship_country = $ship_country;
        return $this;
    }

    public function getShipCountry()
    {
        return $this->ship_country ?? null;
    }

    public function setShipPhone($ship_phone)
    {
        $this->ship_phone = $ship_phone;
        return $this;
    }

    public function getShipPhone()
    {
        return $this->ship_phone ?? null;
    }

    public function setCustom($custom)
    {
        $this->custom = $custom;
        return $this;
    }

    public function getCustom()
    {
        return $this->custom ?? null;
    }

    public function setCustomJson($custom_json)
    {
        $this->custom_json = $custom_json;
        return $this;
    }

    public function getCustomJson()
    {
        return $this->custom_json ?? null;
    }

    public function setRequestEmailGuestCheckout($guestemail)
    {
        $this->request_email_guestcheckout = $guestemail;
        return $this;
    }

    public function getRequestEmailGuestCheckout()
    {
        return $this->request_email_guestcheckout ?? null;
    }

    public function setGuestEmailRequired($required = 0)
    {
        $this->guest_email_required = $required;
        return $this;
    }

    public function getGuestEmailRequired()
    {
        return $this->guest_email_required ?? null;
    }

    public function setNoNote($no_note = 1)
    {
        $this->no_note = $no_note;
        return $this;
    }

    public function getNoNote()
    {
        return $this->no_note ?? null;
    }

    public function setUdf1($udf1)
    {
        $this->udf1 = $udf1;
        return $this;
    }

    public function getUdf1()
    {
        return $this->udf1 ?? null;
    }

    public function setUdf2($udf2)
    {
        $this->udf2 = $udf2;
        return $this;
    }

    public function getUdf2()
    {
        return $this->udf2 ?? null;
    }

    public function setUdf3($udf3)
    {
        $this->udf3 = $udf3;
        return $this;
    }

    public function getUdf3()
    {
        return $this->udf3 ?? null;
    }

    public function setUdf4($udf4)
    {
        $this->udf4 = $udf4;
        return $this;
    }

    public function getUdf4()
    {
        return $this->udf4 ?? null;
    }

    public function setUdf5($udf5)
    {
        $this->udf5 = $udf5;
        return $this;
    }

    public function getUdf5()
    {
        return $this->udf5 ?? null;
    }

    public function setDebug($debug)
    {
        $this->debug = $debug;
        return $this;
    }

    public function getDebug()
    {
        return $this->debug ?? null;
    }

    public function setDebugMerchantkeys($debug_merchantkeys)
    {
        $this->debug_merchantkeys = $debug_merchantkeys;
        return $this;
    }

    public function getDebugMerchantkeys()
    {
        return $this->debug_merchantkeys ?? null;
    }
}

class Amount extends TpayModel
{
    public $amount;
    public $coins;
    public $test_mode = 0;
    public $discount_amount;
    public $discount_rate;
    public $shipping;
    public $currency_code = 'INR';
    public $wallet_enable;
    public $crypto_codes = [];
    public $all_crypto;
    public $disallow_btc;
    public $cmd;
    public $primary_subscription_id;
    public $first_payment_amount;
    public $first_cycle_period;
    public $first_cycle_units;
    public $recurring_amount;
    public $recurring_cycle_period;
    public $recurring_cycle_units;

    public function setTotal($amount)
    {
        $this->amount = $amount;
        return $this;
    }

    public function getTotal()
    {
        return $this->amount ?? null;
    }

    public function setCoins($coins)
    {
        $this->coins = $coins;
        return $this;
    }

    public function getCoins()
    {
        return $this->coins ?? null;
    }

    public function setTestMode($test_mode)
    {
        $this->test_mode = (int) $test_mode;
        return $this;
    }

    public function getTestMode()
    {
        return $this->test_mode ?? 0;
    }

    public function setDiscountAmount($discount_amount)
    {
        $this->discount_amount = $discount_amount;
        return $this;
    }

    public function getDiscountAmount()
    {
        return $this->discount_amount ?? null;
    }

    public function setDiscountRate($discount_rate)
    {
        $this->discount_rate = $discount_rate;
        return $this;
    }

    public function getDiscountRate()
    {
        return $this->discount_rate ?? null;
    }

    public function setShipping($shipping)
    {
        $this->shipping = $shipping;
        return $this;
    }

    public function getShipping()
    {
        return $this->shipping ?? null;
    }

    public function setCurrencyCode($currency_code)
    {
        $this->currency_code = $currency_code;
        return $this;
    }

    public function getCurrencyCode()
    {
        return $this->currency_code ?? 'INR';
    }

    public function setWalletEnable($yes = 1)
    {
        $this->wallet_enable = $yes;
        return $this;
    }

    public function getWalletEnable()
    {
        return $this->wallet_enable ?? null;
    }

    public function setCryptoCodes($currency_codes = [])
    {
        $this->crypto_codes = $currency_codes;
        return $this;
    }

    public function getCryptoCodes()
    {
        return $this->crypto_codes ?? [];
    }

    public function setAllCrypto($all_crypto = 1)
    {
        $this->all_crypto = $all_crypto;
        return $this;
    }

    public function getAllCrypto()
    {
        return $this->all_crypto ?? null;
    }

    public function setDisallowBtc($yes = 0)
    {
        $this->disallow_btc = $yes;
        return $this;
    }

    public function getDisallowBtc()
    {
        return $this->disallow_btc ?? null;
    }

    public function setCmd($cmd)
    {
        $this->cmd = $cmd;
        return $this;
    }

    public function getCmd()
    {
        return $this->cmd ?? null;
    }

    public function setPrimarySubscriptionId($primary_subscription_id)
    {
        $this->primary_subscription_id = $primary_subscription_id;
        return $this;
    }

    public function getPrimarySubscriptionId()
    {
        return $this->primary_subscription_id ?? null;
    }

    public function setFirstPaymentAmount($first_payment_amount)
    {
        $this->first_payment_amount = $first_payment_amount;
        return $this;
    }

    public function getFirstPaymentAmount()
    {
        return $this->first_payment_amount ?? null;
    }

    public function setFirstCyclePeriod($first_cycle_period)
    {
        $this->first_cycle_period = $first_cycle_period;
        return $this;
    }

    public function getFirstCyclePeriod()
    {
        return $this->first_cycle_period ?? null;
    }

    public function setFirstCycleUnits($first_cycle_units)
    {
        $this->first_cycle_units = $first_cycle_units;
        return $this;
    }

    public function getFirstCycleUnits()
    {
        return $this->first_cycle_units ?? null;
    }

    public function setRecurringAmount($recurring_amount)
    {
        $this->recurring_amount = $recurring_amount;
        return $this;
    }

    public function getRecurringAmount()
    {
        return $this->recurring_amount ?? null;
    }

    public function setRecurringCyclePeriod($recurring_cycle_period)
    {
        $this->recurring_cycle_period = $recurring_cycle_period;
        return $this;
    }

    public function getRecurringCyclePeriod()
    {
        return $this->recurring_cycle_period ?? null;
    }

    public function setRecurringCycleUnits($recurring_cycle_units)
    {
        $this->recurring_cycle_units = $recurring_cycle_units;
        return $this;
    }

    public function getRecurringCycleUnits()
    {
        return $this->recurring_cycle_units ?? null;
    }
}

class Transaction extends TpayModel
{
    public $amount;

    public function setAmount($amount)
    {
        $this->amount = $amount;
        return $this;
    }

    public function getAmount()
    {
        return $this->amount ?? null;
    }
}

class RedirectUrls extends TpayModel
{
    public $returnUrl;
    public $cancel_url;
    public $notify_url;
    public $image_url;

    public function setReturnUrl($url)
    {
        $this->returnUrl = $url;
        return $this;
    }

    public function getReturnUrl()
    {
        return $this->returnUrl ?? null;
    }

    public function setCancelUrl($url)
    {
        $this->cancel_url = $url;
        return $this;
    }

    public function getCancelUrl()
    {
        return $this->cancel_url ?? null;
    }

    public function setNotifyUrl($url)
    {
        $this->notify_url = $url;
        return $this;
    }

    public function getNotifyUrl()
    {
        return $this->notify_url ?? null;
    }

    public function setImageUrl($image_url)
    {
        $this->image_url = $image_url;
        return $this;
    }

    public function getImageUrl()
    {
        return $this->image_url ?? null;
    }
}
