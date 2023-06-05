<?php

namespace Robin001\LaravelAmole;

use Illuminate\Support\Str;

class Customer
{
    /**
     * @var string
     */
    public string $firstName;
    /**
     * @var string
     */
    public string $secondName;
    /**
     * @var string
     */
    public string $status;
    /**
     * @var string
     */
    public string $kYCLevel;
    /**
     * @var string
     */
    public string $mobileTel;
    /**
     * @var string
     */
    public string $email;
    /**
     * @var string
     */
    public string $address1;
    /**
     * @var string
     */
    public string $city;
    /**
     * @var string
     */
    public string $country;
    /**
     * @var string
     */
    public string $language;
    /**
     * @var string
     */
    public string $iDNumber;
    /**
     * @var string
     */
    public string $loyaltyIDNumber;
    /**
     * @var string
     */
    public string $extKey1;
    /**
     * @var string
     */
    public string $extKey2;
    /**
     * @var string
     */
    public string $extKey3;
    /**
     * @var Accounts[]
     */
    public array $accounts;



    /**
     * @param string $customer
     * @return void
     */
    public  function __construct($customer)
    {
         foreach($customer as $key => $value){
             if($key!='Accounts'){
                 $key =  Str::camel($key);
                 $this->$key = $value;
             }

        }

        //populate accounts
        foreach ($customer['Accounts'] as $account){
           $this->accounts[] = new Account($account);
        }
    }


    public function __toString(){
        return json_encode($this);
    }


}


