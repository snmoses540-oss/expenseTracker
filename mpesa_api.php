<?php
class MpesaAPI {
    private $consumer_key;
    private $consumer_secret;
    private $business_shortcode;
    private $passkey;
    private $environment = 'sandbox'; // or 'production'
    
    public function __construct() {
        $this->consumer_key = 'KyUlgANX3cwXaBmSsoufmAY62bhSWXVsUI6qNIncw0Kn9lIc';
        $this->consumer_secret = 'm7AAAgbPl1vIqzDERSGksUmORbQsT3hmojvR5c0UabHnMaSsP1zEvoWeTQC1FJRJ';
        $this->business_shortcode = '174379'; // Sandbox test shortcode
        $this->passkey = 'bfb279f9aa9bdbcf158e97dd71a467cd2e0c893059b10f78e6b72ada1ed2c919'; // Sandbox passkey
    }
    
    // Get OAuth Access Token
    private function getAccessToken() {
        $url = $this->environment == 'sandbox' 
            ? 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials'
            : 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials';
        
        $credentials = base64_encode($this->consumer_key . ':' . $this->consumer_secret);
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, ['Authorization: Basic ' . $credentials]);
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $curl_response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($http_code == 200) {
            $result = json_decode($curl_response, true);
            return $result['access_token'] ?? null;
        }
        return null;
    }
    
    // STK Push Simulation (Lipa Na M-Pesa Online)
    public function stkPush($phone, $amount, $account_ref, $transaction_desc) {
        $access_token = $this->getAccessToken();
        if (!$access_token) {
            return ['success' => false, 'message' => 'Failed to get access token'];
        }
        
        // Format phone number (remove 0 or +254, ensure 254 format)
        $phone = preg_replace('/^0/', '254', $phone);
        $phone = preg_replace('/^\+254/', '254', $phone);
        
        $timestamp = date('YmdHis');
        $password = base64_encode($this->business_shortcode . $this->passkey . $timestamp);
        
        $url = $this->environment == 'sandbox'
            ? 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest'
            : 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest';
        
        $curl_post_data = [
            'BusinessShortCode' => $this->business_shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => round($amount),
            'PartyA' => $phone,
            'PartyB' => $this->business_shortcode,
            'PhoneNumber' => $phone,
            'CallBackURL' => 'https://yourdomain.com/mpesa_callback.php',
            'AccountReference' => $account_ref,
            'TransactionDesc' => $transaction_desc
        ];
        
        $data_string = json_encode($curl_post_data);
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $curl_response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($http_code == 200) {
            $result = json_decode($curl_response, true);
            if (isset($result['ResponseCode']) && $result['ResponseCode'] == '0') {
                return [
                    'success' => true,
                    'message' => 'STK Push sent successfully',
                    'checkout_request_id' => $result['CheckoutRequestID'],
                    'merchant_request_id' => $result['MerchantRequestID']
                ];
            } else {
                return [
                    'success' => false,
                    'message' => $result['errorMessage'] ?? 'STK Push failed'
                ];
            }
        } else {
            return [
                'success' => false,
                'message' => 'Failed to connect to M-Pesa',
                'response' => $curl_response
            ];
        }
    }
    
    // Query STK Push Status
    public function queryStatus($checkout_request_id) {
        $access_token = $this->getAccessToken();
        if (!$access_token) {
            return ['success' => false, 'message' => 'Failed to get access token'];
        }
        
        $timestamp = date('YmdHis');
        $password = base64_encode($this->business_shortcode . $this->passkey . $timestamp);
        
        $url = $this->environment == 'sandbox'
            ? 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query'
            : 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query';
        
        $curl_post_data = [
            'BusinessShortCode' => $this->business_shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkout_request_id
        ];
        
        $data_string = json_encode($curl_post_data);
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $access_token
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data_string);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $curl_response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($http_code == 200) {
            return json_decode($curl_response, true);
        }
        return null;
    }
    
    // Simulate real M-Pesa transactions (for demo/testing)
    public function simulateTransaction($phone, $amount) {
        // In production, this would be replaced by actual API calls
        // For demo, we'll generate realistic transaction data
        
        $transactions = [];
        $count = rand(3, 8);
        
        for ($i = 0; $i < $count; $i++) {
            $transactions[] = [
                'reference_code' => 'MPESA' . date('Ymd') . rand(100000, 999999),
                'amount' => rand(100, 50000),
                'transaction_date' => date('Y-m-d H:i:s', strtotime('-' . rand(0, 30) . ' minutes')),
                'phone' => $phone,
                'name' => 'Customer ' . rand(100, 999),
                'status' => 'Completed'
            ];
        }
        
        return $transactions;
    }
}
?>