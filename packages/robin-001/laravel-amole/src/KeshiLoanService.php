<?php

namespace Robin001\LaravelAmole;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;

class KeshiLoanService
{
    protected $headers;
    protected $authorization;
    protected $uuid;
    protected $data;

    public function __construct()
    {
        $this->authorization = [
            'username' => config('amole.keshi_username'),
            'password' => config('amole.keshi_password'),
        ];
        $this->headers = [
            'Content-Type' => "application/json",
        ];
        
        $this->uuid= strtoupper(str_replace("-","",Str::uuid()->toString()));
        $this->headers['Cookie'] = "JSESSIONID=".$this->uuid;
    }

    private function callKeshi($data){
        logger($this->authorization);
        logger($this->headers);
        logger($this->data);
        $response = Http::withHeaders($this->headers)
            ->withBasicAuth($this->authorization['username'],$this->authorization['password'])
            ->withoutVerifying()
            ->post(config('amole.keshi_url'), $data);

        logger("The response =");
        logger($response->body());

        $json = json_decode($response, true);
        
        return $json;

    }


    public function postToKeshi($incomming)
    {
        $this->data = $incomming;
        $response = $this->callKeshi($this->data);
        // $response = [
        //     "menuText"=> "Welcome to Bank of Oromia OroLoan. Please select;\n1.Check loan limit\n2.Request loan\n3.Repay loan\n4.MiniStatement",
        //     "close"=> true];
        return $response;
    }


}
