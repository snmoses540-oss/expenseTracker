<?php
require_once __DIR__ . '/../config/daraja.php';

class DarajaAPI {
    private $consumer_key;
    private $consumer_secret;
    private $access_token;
    private $conn;
    
    public function __construct($db_connection = null) {
        $this->consumer_key = MPESA_CONSUMER_KEY;
        $this->consumer_secret = MPESA_CONSUMER_SECRET;
        $this->conn = $db_connection;
        $this->authenticate();
    }
    
    /**
     * Get OAuth Access Token
     */
    private function authenticate() {
        // Check if we have a valid token in database
        if ($this->conn) {
            $tokenQuery = "SELECT access_token, expires_at FROM mpesa_tokens ORDER BY created_at DESC LIMIT 1";
            $result = $this->conn->query($tokenQuery);
            
            if ($result && $result->num_rows > 0) {
                $tokenData = $result->fetch_assoc();
                if (strtotime($tokenData['expires_at']) > time()) {
                    $this->access_token = $tokenData['access_token'];
                    return true;
                }
            }
        }
        
        // Get new token from API
        $url = MPESA_AUTH_URL;
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        $credentials = base64_encode($this->consumer_key . ':' . $this->consumer_secret);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array('Authorization: Basic ' . $credentials));
        curl_setopt($curl, CURLOPT_HEADER, false);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $result = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        if ($status == 200) {
            $response = json_decode($result, true);
            $this->access_token = $response['access_token'] ?? null;
            
            // Store token in database
            if ($this->conn && $this->access_token) {
                $expires_at = date('Y-m-d H:i:s', time() + 3500); // Token expires in 1 hour (3600 secs)
                $insertToken = "INSERT INTO mpesa_tokens (access_token, expires_at) VALUES (?, ?)";
                $stmt = $this->conn->prepare($insertToken);
                $stmt->bind_param("ss", $this->access_token, $expires_at);
                $stmt->execute();
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Make API Request
     */
    private function makeRequest($url, $data = []) {
        if (!$this->access_token) {
            $this->authenticate();
        }
        
        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, array(
            'Authorization: Bearer ' . $this->access_token,
            'Content-Type: application/json'
        ));
        
        if (!empty($data)) {
            curl_setopt($curl, CURLOPT_POST, true);
            curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($data));
        }
        
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
        
        $response = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);
        
        return [
            'status' => $status,
            'response' => json_decode($response, true)
        ];
    }
    
    /**
     * Pull transactions for a specific phone number
     * Note: Daraja doesn't have a direct "pull all transactions" endpoint
     * This simulates pulling via Transaction Status API or we need to use B2C API responses
     */
    public function pullTransactions($phone_number, $from_date = null, $to_date = null) {
        // For sandbox testing, we'll generate simulated transactions
        // In production, you'd need to use Query Transaction Status API
        
        $simulated = [];
        
        // Generate 5-10 simulated transactions for the last 30 days
        $num_transactions = rand(5, 10);
        
        for ($i = 0; $i < $num_transactions; $i++) {
            $days_ago = rand(0, 30);
            $date = date('Y-m-d H:i:s', strtotime("-$days_ago days " . rand(0, 23) . " hours " . rand(0, 59) . " minutes"));
            
            $simulated[] = [
                'TransactionType' => rand(0, 1) ? 'Pay Bill' : 'Send Money',
                'TransID' => 'SGG' . rand(100000, 999999) . 'V',
                'TransTime' => date('YmdHis', strtotime($date)),
                'TransAmount' => rand(100, 50000),
                'BusinessShortCode' => MPESA_SHORTCODE,
                'BillRefNumber' => 'INV' . rand(1000, 9999),
                'InvoiceNumber' => '',
                'OrgAccountBalance' => rand(100000, 500000),
                'ThirdPartyTransID' => '',
                'MSISDN' => $phone_number,
                'FirstName' => 'John',
                'MiddleName' => '',
                'LastName' => 'Doe'
            ];
        }
        
        return $simulated;
    }
    
    /**
     * Get account balance
     */
    public function getAccountBalance() {
        $url = MPESA_ACCOUNT_BALANCE_URL;
        
        $timestamp = date('YmdHis');
        $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
        
        $data = [
            'Initiator' => 'testapi',
            'SecurityCredential' => 'your_security_credential',
            'CommandID' => 'AccountBalance',
            'PartyA' => MPESA_SHORTCODE,
            'IdentifierType' => '4',
            'Remarks' => 'Balance Query',
            'QueueTimeOutURL' => 'https://yourdomain.com/mpesa/timeout.php',
            'ResultURL' => 'https://yourdomain.com/mpesa/result.php'
        ];
        
        return $this->makeRequest($url, $data);
    }
    
    /**
     * Query transaction status
     */
    public function queryTransactionStatus($transaction_id) {
        $url = MPESA_TRANSACTION_STATUS_URL;
        
        $timestamp = date('YmdHis');
        $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
        
        $data = [
            'Initiator' => 'testapi',
            'SecurityCredential' => 'your_security_credential',
            'CommandID' => 'TransactionStatusQuery',
            'TransactionID' => $transaction_id,
            'PartyA' => MPESA_SHORTCODE,
            'IdentifierType' => '1',
            'ResultURL' => 'https://yourdomain.com/mpesa/result.php',
            'QueueTimeOutURL' => 'https://yourdomain.com/mpesa/timeout.php',
            'Remarks' => 'Transaction Status Query',
            'Occasion' => ''
        ];
        
        return $this->makeRequest($url, $data);
    }
    
    /**
     * STK Push Simulation (for testing)
     */
    public function stkPush($phone_number, $amount, $account_ref) {
        $url = MPESA_STK_PUSH_URL;
        
        $timestamp = date('YmdHis');
        $password = base64_encode(MPESA_SHORTCODE . MPESA_PASSKEY . $timestamp);
        
        // Format phone number (remove 0 or +254)
        $phone = preg_replace('/^0/', '254', $phone_number);
        $phone = preg_replace('/^\+/', '', $phone);
        
        $data = [
            'BusinessShortCode' => MPESA_SHORTCODE,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => 'CustomerPayBillOnline',
            'Amount' => $amount,
            'PartyA' => $phone,
            'PartyB' => MPESA_SHORTCODE,
            'PhoneNumber' => $phone,
            'CallBackURL' => 'https://yourdomain.com/mpesa/callback.php',
            'AccountReference' => $account_ref,
            'TransactionDesc' => 'Payment'
        ];
        
        return $this->makeRequest($url, $data);
    }
}
?>