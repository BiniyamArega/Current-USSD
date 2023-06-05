<?php

namespace Robin001\LaravelAmole;

use Illuminate\Support\Str;

class Transaction
{
    public string $transRefNo;
    public string $transDate;
    public string $transDesc;
    public string $amount;

    public function __construct($transaction)
    {
        foreach($transaction as $key => $value){
            $key =  Str::camel($key);
            $this->$key = $value;
        }
    }

    public function __toString()
    {
        return json_encode($this);
    }
}
