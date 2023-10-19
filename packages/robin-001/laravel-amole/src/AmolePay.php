<?php

namespace Robin001\LaravelAmole;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Robin001\LaravelAmole\Models\PaymentAction;

class AmolePay
{

    protected $headers;
    protected $uuid;
    public function __construct(){
        $this->headers=[
            "HDR_Signature"=>config('amole.signature'),
            "HDR_UserName"=>config('amole.username'),
            "HDR_Password"=>config('amole.password'),
            "Content-Type"=>"application/x-www-form-urlencoded",
            "HDR_IPAddress"=>"0.0.0.0"
        ];
        $this->uuid= strtoupper(str_replace("-","",Str::uuid()->toString()));
    }


    /**
     * @param $customerId
     * @return TransactionResponse
     * @throws \Exception
     */
    public function makePayment($customer_id,$amount,$action,$pin=null,$description='ussd payment',$additional_info=[]):TransactionResponse{

        logger($this->headers);

        $data=[
            'BODY_CardNumber'=>$customer_id,
            'BODY_SourceTransID'=>$this->uuid,
            'BODY_PaymentAction' => $action,//payment action/payment type
            'BODY_AmountX'=>$amount,
            'BODY_AmoleMerchantID'=>config('amole.merchant_id'),
            'BODY_OrderDescription'=>$description
        ]+$additional_info;

        if (isset($pin)){
            $data['BODY_PIN']=$pin;
        }
        logger($data);
        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.pay_url'),$data);


      //  $response ='[{"HDR_ResponseID":"748918","HDR_ResponseDate":"2022-08-02T08:15:10.7741552+03:00","HDR_Acknowledge":"Success","HDR_ReferenceNumber":"2089299","HDR_SourceTransID":"92d7c712-1f02-4346-a","BODY_AuthorizationCode":"6005173689","BODY_PaymentCardType":"","BODY_CardNumber":"+251911999999","BODY_Amount":"123.45","BODY_PaymentAction":"01","MSG_ErrorCode":"00001","MSG_ShortMessage":"Success","MSG_LongMessage":"Transaction was successfully processed"}]';
        logger($response);

        $json = json_decode($response,true);

        if($json[0]['HDR_Acknowledge']=='Failure'){
            throw new \Exception($json[0]['MSG_LongMessage']);
        }

        //print_r($json[0]);
        return new TransactionResponse($json[0]);
    }

    public function payMerchant($customer_id,$amount,$merchant_id,$pin=null,$description='ussd payment',$addinfo1='',$addinfo2=''):TransactionResponse{

        logger($this->headers);

        $data=[
            'BODY_CardNumber'=>$customer_id,
            'BODY_SourceTransID'=>$this->uuid,
            'BODY_PaymentAction' => PaymentAction::SALE,//payment action/payment type
            'BODY_AmountX'=>$amount,
            'BODY_AmoleMerchantID'=>config('amole.merchant_id'),
            'BODY_AdditionalInfo2'=>$merchant_id,
            'BODY_OrderDescription'=>$description
        ];

        if (isset($pin)){
            $data['BODY_PIN']=$pin;
        }

        logger($data);


        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.pay_url'),$data);
        logger($response);

        $json = json_decode($response,true);

        if($json[0]['HDR_Acknowledge']=='Failure'){
            throw new \Exception($json[0]['MSG_LongMessage']);
        }
        return new TransactionResponse($json[0]);
    }

    public function airtimeTopUp($customer_id,$amount ,$add_info=[],$pin=null,$vendor_account,$topup_type):TransactionResponse{
        //additional info2 is the number of the receipient if buying for other
        logger($this->headers);

        $data=[
            'BODY_CardNumber'=>$customer_id,
            'BODY_SourceTransID'=>$this->uuid,
            'BODY_PaymentAction' => PaymentAction::AIRTIME_TOPUP,//payment action/payment type
            'BODY_AmountX'=>$amount,
            'BODY_AmoleMerchantID'=>config('amole.merchant_id'),
            'BODY_OrderDescription'=>__FUNCTION__,
            'BODY_VendorAccount'=>$vendor_account,
            'BODY_AdditionalInfo1'=>$topup_type,
        ]+$add_info;


        if (isset($pin)){
            $data['BODY_PIN']=$pin;
        }

        logger($data);

        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.pay_url'),$data);

        logger($response);

        $json = json_decode($response,true);

        if($json[0]['HDR_Acknowledge']=='Failure'){
            throw new \Exception($json[0]['MSG_LongMessage']);
        }

        return new TransactionResponse($json[0]);
    }

    public function ticketPayment($customer_id,$amount,$pin=null,$additional_info=[]):TransactionResponse{

        logger($this->headers);

        $data=[
            'BODY_CardNumber'=>$customer_id,
            'BODY_SourceTransID'=>$this->uuid,
            'BODY_PaymentAction' => PaymentAction::BILL_PAYMENT,//payment action/payment type
            'BODY_AmountX'=>$amount,
            'BODY_AmoleMerchantID'=>config('amole.merchant_id'),
            'BODY_OrderDescription'=>__FUNCTION__,
            'BODY_AdditionalInfo1'=>'CONTENT',
            'BODY_AdditionalInfo2'=>$additional_info['item'],
            'BODY_AdditionalInfo3'=>$additional_info['quantity'],
            'BODY_AdditionalInfo4'=>$customer_id,//receiver mobile number
            'BODY_AdditionalInfo5'=>$additional_info['reference'],

        ];

        if (isset($pin)){
            $data['BODY_PIN']=$pin;
        }

        logger($data);

        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.pay_url'),$data);

        logger($response);

        $json = json_decode($response,true);

        if($json[0]['HDR_Acknowledge']=='Failure'){
            throw new \Exception($json[0]['MSG_LongMessage']);
        }

        return new TransactionResponse($json[0]);
    }

    public function billLookup($customer_id,$additional_info=[]):TransactionResponse{

        logger($this->headers);

        $data=[
                'BODY_CardNumber'=>$customer_id,
                'BODY_SourceTransID'=>$this->uuid,
                'BODY_PaymentAction' => PaymentAction::BILL_LOOKUP,//payment action/payment type
                'BODY_AmoleMerchantID'=>config('amole.merchant_id'),
                'BODY_OrderDescription'=>__FUNCTION__
            ]+$additional_info;


        if (isset($pin)){
            $data['BODY_PIN']=$pin;
        }

        logger($data);

        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.pay_url'),$data);

        logger($response);

        $json = json_decode($response,true);

        if($json[0]['HDR_Acknowledge']=='Failure'){
            throw new \Exception($json[0]['MSG_LongMessage']);
        }

        return new TransactionResponse($json[0]);
    }

    public function billPayment($customer_id,$amount,$pin=null,$additional_info=[]):TransactionResponse{

        logger($this->headers);

        $data=[
            'BODY_CardNumber'=>$customer_id,
            'BODY_SourceTransID'=>$this->uuid,
            'BODY_PaymentAction' => PaymentAction::BILL_PAYMENT,//payment action/payment type
            'BODY_AmoleMerchantID'=>config('amole.merchant_id'),
            'BODY_OrderDescription'=>__FUNCTION__
        ]+$additional_info;

        if(isset($amount)){
            $data[ 'BODY_AmountX']=$amount;
        }

        if (isset($pin)){
            $data['BODY_PIN']=$pin;
        }

        logger($data);

        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.pay_url'),$data);

        logger($response);

        $json = json_decode($response,true);
        if(!isset($json[0]['HDR_Acknowledge'])){
            throw new \Exception($response);
        }

        if($json[0]['HDR_Acknowledge']=='Failure'){
            throw new \Exception($json[0]['MSG_LongMessage']);
        }

        return new TransactionResponse($json[0]);
    }

}
