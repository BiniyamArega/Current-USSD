<?php

namespace Robin001\LaravelAmole;

use Illuminate\Support\Str;

class Account
{
    /**
     * @var string
     */
    public string $name;
    /**
     * @var string
     */
    public string $accountNumber;
    /**
     * @var string
     */
    public string $status;
    /**
     * @var string
     */
    public string $productType;
    /**
     * @var string
     */
    public string $accountOpenDate;
    /**
     * @var string
     */
    public string $activeFlag;
    /**
     * @var string
     */
    public string $dormantFlag;
    /**
     * @var string
     */
    public string $allowDebitFlag;
    /**
     * @var string
     */
    public string $allowCreditFlag;
    /**
     * @var string
     */
    public string $currencyCode;
    /**
     * @var string
     */
    public string $branchCode;
    /**
     * @var string
     */
    public string $availableBalance;

    /**
     * @var string
     */
    public string $transferOut;

    /**
     * @var string
     */
    public string $usageType;

    /**
     * @var string
     */
    public string $shortName;

    /**
     * @var Transaction[]
     */
    public array $last5Trans;

    /**
     * @param  $account
     * @return void
     */
    public function __construct($account)
    {
        foreach($account as $key => $value) {
            if ($key != 'Last5Trans') {
                $key = Str::camel($key);
                $this->$key = $value;
            }
        }

        //populate transactions;
        if(isset($account['Last5Trans'])){
            foreach ($account['Last5Trans'] as $transaction){
                $this->last5Trans[]=new Transaction($transaction);
            }
        }

    }

    public function __toString()
    {
        return json_encode($this);
    }


}
