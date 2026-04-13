<?php
class BankAPI {
    private $api_key;
    private $api_secret;
    
    public function __construct() {
        // In production, use real bank API credentials
        $this->api_key = 'YOUR_BANK_API_KEY';
        $this->api_secret = 'YOUR_BANK_API_SECRET';
    }
    
    // Simulate bank transactions (for demo)
    public function fetchTransactions($account_number, $days = 30) {
        // In production, this would connect to real bank APIs
        // For demo, generate realistic bank transactions
        
        $transactions = [];
        $count = rand(5, 15);
        $banks = ['KCB', 'Equity', 'Cooperative', 'NCBA', 'Absa', 'StanChart', 'DTB'];
        $bank = $banks[array_rand($banks)];
        
        for ($i = 0; $i < $count; $i++) {
            $transactions[] = [
                'reference_code' => $bank . rand(10000, 99999) . date('Ymd'),
                'amount' => rand(1000, 100000),
                'transaction_date' => date('Y-m-d H:i:s', strtotime('-' . rand(0, $days) . ' days -' . rand(0, 23) . ' hours')),
                'account' => $account_number,
                'description' => $this->getRandomDescription(),
                'type' => rand(0, 1) ? 'debit' : 'credit',
                'balance' => rand(50000, 500000)
            ];
        }
        
        // Sort by date (newest first)
        usort($transactions, function($a, $b) {
            return strtotime($b['transaction_date']) - strtotime($a['transaction_date']);
        });
        
        return $transactions;
    }
    
    private function getRandomDescription() {
        $descriptions = [
            'Salary Deposit', 'Online Purchase', 'ATM Withdrawal', 'Bill Payment',
            'POS Transaction', 'Transfer to Mobile', 'Loan Disbursement', 'Interest Earned',
            'Bank Charges', 'Dividend Payment', 'Rent Payment', 'Utility Bill',
            'School Fees', 'Medical Payment', 'Insurance Premium', 'Investment Return'
        ];
        return $descriptions[array_rand($descriptions)];
    }
    
    // Verify account
    public function verifyAccount($account_number, $bank_code) {
        // In production, verify with bank API
        return [
            'verified' => true,
            'account_name' => 'JOHN DOE',
            'bank_name' => $this->getBankName($bank_code)
        ];
    }
    
    private function getBankName($code) {
        $banks = [
            'KCB' => 'Kenya Commercial Bank',
            'EQTY' => 'Equity Bank',
            'COOP' => 'Cooperative Bank',
            'NCBA' => 'NCBA Bank',
            'ABSA' => 'Absa Bank',
            'SCBL' => 'Standard Chartered',
            'DTB' => 'Diamond Trust Bank'
        ];
        return $banks[$code] ?? 'Unknown Bank';
    }
}
?>