<?php

namespace Robin001\LaravelAmole;

use Illuminate\Support\Str;

class TransactionResponse
{
    public string $hdrResponseId;
    public string $hdrResponseDate;
    public string $hdrAcknowledge;
    public string $hdrReferenceNumber;
    public string $hdrSourceTransId;
    public string $bodyAuthorizationCode;
    public string $bodyPaymentCardType;
    public string $bodyCardNumber;
    public string $bodyAmount;
    public string $bodyPaymentAction;
    public string $msgErrorCode;
    public string $msgShortMessage;
    public string $msgLongMessage;

    public  function __construct($response)
    {

        foreach ($response as $key => $value) {
            $key = Str::camel($this->customCameCase($key));
            $this->$key = $value;
        }
    }

    function customCameCase($param){
        $param = str_replace('HDR','hdr',$param);
        $param = str_replace('BODY','body',$param);
        return str_replace('MSG','msg',$param);
    }
}
