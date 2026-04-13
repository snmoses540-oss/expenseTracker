<?php
define('MPESA_ENV', 'sandbox'); // Change to 'production' for live
define('MPESA_CONSUMER_KEY', 'KyUlgANX3cwXaBmSsoufmAY62bhSWXVsUI6qNIncw0Kn9lIc');
define('MPESA_CONSUMER_SECRET', 'm7AAAgbPl1vIqzDERSGksUmORbQsT3hmojvR5c0UabHnMaSsP1zEvoWeTQC1FJRJ');
define('MPESA_PASSKEY', ''); // You'll get this from Safaricom
define('MPESA_SHORTCODE', '174379'); // Use your shortcode or test shortcode

// API URLs based on environment
if (MPESA_ENV === 'production') {
    define('MPESA_AUTH_URL', 'https://api.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');
    define('MPESA_STK_PUSH_URL', 'https://api.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
    define('MPESA_QUERY_URL', 'https://api.safaricom.co.ke/mpesa/stkpushquery/v1/query');
    define('MPESA_TRANSACTION_STATUS_URL', 'https://api.safaricom.co.ke/mpesa/transactionstatus/v1/query');
    define('MPESA_ACCOUNT_BALANCE_URL', 'https://api.safaricom.co.ke/mpesa/accountbalance/v1/query');
    define('MPESA_REVERSAL_URL', 'https://api.safaricom.co.ke/mpesa/reversal/v1/request');
} else {
    define('MPESA_AUTH_URL', 'https://sandbox.safaricom.co.ke/oauth/v1/generate?grant_type=client_credentials');
    define('MPESA_STK_PUSH_URL', 'https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest');
    define('MPESA_QUERY_URL', 'https://sandbox.safaricom.co.ke/mpesa/stkpushquery/v1/query');
    define('MPESA_TRANSACTION_STATUS_URL', 'https://sandbox.safaricom.co.ke/mpesa/transactionstatus/v1/query');
    define('MPESA_ACCOUNT_BALANCE_URL', 'https://sandbox.safaricom.co.ke/mpesa/accountbalance/v1/query');
    define('MPESA_REVERSAL_URL', 'https://sandbox.safaricom.co.ke/mpesa/reversal/v1/request');
}
?>