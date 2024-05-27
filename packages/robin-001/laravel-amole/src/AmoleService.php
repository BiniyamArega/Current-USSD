<?php

namespace Robin001\LaravelAmole;

use GuzzleHttp\Client;
use http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Robin001\LaravelAmole\Exception\CustomerNotFoundException;

class AmoleService
{
    protected $headers;
    protected $uuid;
    protected $data;

    public function __construct()
    {
        $this->headers = [
            "HDR_Signature" => config('amole.signature'),
            "HDR_UserName" => config('amole.username'),
            "HDR_Password" => config('amole.password'),
            "Content-Type" => "application/x-www-form-urlencoded",
            "HDR_IPAddress" => "0.0.0.0"
        ];

        $this->uuid= strtoupper(str_replace("-","",Str::uuid()->toString()));
        $this->data['BODY_SourceTransID'] = $this->uuid;
    }

    private function callAmole(){
        //logger($this->headers);
        logger($this->data);
        $response = Http::withHeaders($this->headers)
            ->asForm()
            ->withoutVerifying()
            ->post(config('amole.service_url'), $this->data);

        logger($response);
        $response = str_replace("\\r\\n", "", $response);
        $response = str_replace("  ", "", $response);
        $response = str_replace("\\", "", $response);
        $response = str_replace("\"{", "{", $response);
        $response = str_replace("}\"", "}", $response);

        $json = json_decode($response, true);
        if ($json[0]['HDR_Acknowledge'] == 'Failure') {
            throw new \Exception($json[0]['MSG_LongMessage'], $json[0]['MSG_ErrorCode']);
        }
        return $json[0];

    }


    /**
     * @param $customerId
     * @return Customer
     * @throws \Exception
     */
    public function customerGet($customerId): Customer
    {
        $this->data['BODY_ServiceRequest'] = "<Service>CustomerGet</Service><KeyValue>$customerId</KeyValue>";
        $response = $this->callAmole($this->data);
        if($response['MSG_ErrorCode'] == '00001'){
            return new Customer($response['BODY_ServiceResponse']);
        }else{
            return $response;
        }
    }

    public function customerAdd($customer): Customer
    {
        $this->data['BODY_ServiceRequest'] =  "<Service>CustomerAdd</Service><FirstName>$customer->first_name</FirstName><SecondName>$customer->second_name</SecondName><ThirdName/><MobileNumber>$customer->mobile_tel</MobileNumber><Email>$customer->email</Email><City>$customer->city</City><Country>Ethiopia</Country><Nationality>Ethiopia</Nationality><Residency>Ethiopia</Residency><Language>$customer->language</Language><Gender>$customer->gender</Gender><BirthDate>$customer->dob</BirthDate><ExtKey1/><ExtKey2/><ExtKey3/><SourceCode>USSDO</SourceCode><DeviceID>$customer->agent_device_id</DeviceID>";

        return new Customer($this->callAmole($this->data)['BODY_ServiceResponse']);
    }

    /**
     * @param $accountId
     * @param bool $merchant
     * @return array|string|string[]
     * @throws \Exception
     */
    public function accountGet($accountId, bool $merchant): Account
    {
        if ($merchant) {
            $this->data['BODY_ServiceRequest'] = "<Service>AccountGet</Service><KeyValue></KeyValue><MerchantKey>$accountId</MerchantKey>";
        } else {
            $this->data['BODY_ServiceRequest'] = "<Service>AccountGet</Service><KeyValue>$accountId</KeyValue><MerchantKey></MerchantKey>";
        }

        return new Account($this->callAmole($this->data)['BODY_ServiceResponse']);
    }

    /**
     * @param $account_id
     * @param bool $merchant
     * @return array|Account
     * @throws \Exception
     */
    public function accountGetAll($account_id, bool $merchant): array
    {

        if ($merchant) {
            $this->data['BODY_ServiceRequest'] = "<Service>AccountGetAll</Service><KeyValue></KeyValue><MerchantKey>$account_id</MerchantKey><IncludeCBS>Y</IncludeCBS>";
        } else {
            $this->data['BODY_ServiceRequest'] = "<Service>AccountGetAll</Service><KeyValue>$account_id</KeyValue><MerchantKey></MerchantKey><IncludeCBS>Y</IncludeCBS>";
        }

        $account_array = $this->callAmole($this->data)['BODY_ServiceResponse']['Accounts'];
        foreach ($account_array as $account) {
            $accounts[] = new Account($account);
        }
        return $accounts;
    }

    public function transfer($source_account, $destiantion_account, $pin, $amount, $bank_id){
        $this->data['BODY_ServiceRequest'] = "<Service>Transfer</Service><SourceAccount>".$source_account."</SourceAccount><DestAccount>".$destiantion_account."</DestAccount><Amount>".$amount."</Amount><PIN>".$pin."</PIN><DestBankID>".$bank_id."</DestBank>";
        return $this->callAmole($this->data);
    }


    public function transferP2P($customer_id, $pin, $destiantion_account, $amount){
        $this->data['BODY_ServiceRequest'] = "<Service>TransferP2P</Service><MerchantID>" . config('amole.merchant_id') . "</MerchantID><SourceAccount>" . $customer_id . "</SourceAccount><OTP>" . $pin . "</OTP><DestMobile>" . $destiantion_account . "</DestMobile><Amount>" . $amount . "</Amount>";
        return $this->callAmole($this->data);
    }

    public function transferP2PLookup($destiantion_account, $vendor_code){
        $this->data['BODY_ServiceRequest'] = "<Service>TransferP2PLookup</Service><MerchantID>" . config('amole.merchant_id') ."</MerchantID><DestMobile>".$destiantion_account."</DestMobile><VendorCode>".$vendor_code."</VendorCode>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function transferBanks(){
        $this->data['BODY_ServiceRequest'] = "<Service>TransferBanks</Service><IncludeAllBanks>N</IncludeAllBanks>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }
    
    public function telebirrTransfer($source_account, $pin, $destiantion_account, $amount){
        $this->data['BODY_ServiceRequest'] = "<Service>TelebirrTransfer</Service><MerchantID>" . config('amole.merchant_id') . "</MerchantID><SourceAccount>".$source_account."</SourceAccount><OTP>".$pin."</OTP><DestMobile>".$destiantion_account."</DestMobile><Amount>".$amount."</Amount>";
        return $this->callAmole($this->data);
    }

    public function nameLookup($destiantion_account, $bank_id = '')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>NameLookup</Service><KeyValue>".$destiantion_account."</KeyValue><DestBankID>".$bank_id."</DestBank>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function contentGetTypes($language = 'EN')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>ContentGetTypes</Service><Language>" . $language . "</Language>";
        return $this->callAmole($this->data);
    }

    public function contentGetCat($content_type_id, $language = 'EN')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>ContentGetCat</Service><ContentTypeID>$content_type_id</ContentTypeID><Language>$language</Language>";
        return $this->callAmole($this->data);
    }

    public function contentGetItems($content_category_id, $language = 'EN')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>ContentGetItems</Service><CategoryID>$content_category_id</CategoryID><Language>$language</Language>";
        return $this->callAmole($this->data);
    }

    public function contentCalc($item_id, $quantity, $language = 'EN')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>ContentCalc</Service><KeyValue>$item_id</KeyValue><Quantity>$quantity</Quantity><Language>$language</Language>";
        return $this->callAmole($this->data);
    }

    public function contentGetItemPrice($item_id, $language = 'EN')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>ContentGetItemPrice</Service><ItemID>$item_id</ItemID><Language>$language</Language>";
        return $this->callAmole($this->data);
    }

    public function airtimeInventory(){
        $this->data['BODY_ServiceRequest'] = "<Service>AirtimeInventory</Service>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function airtimeGetPIN($reference_number)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>AirtimeGetPIN</Service><MerchantID>" . config('amole.merchant_id') . "</MerchantID><KeyValue>" . $reference_number . "</KeyValue>";
        return $this->callAmole($this->data);
    }

    public function accountLock($customer_id, $account_number = "All")
    {
        $this->data = [
            'BODY_SourceTransID' => $this->uuid
        ];

        $this->data['BODY_ServiceRequest'] = "<Service>AccountLock</Service><KeyValue>$customer_id</KeyValue><MerchantKey>". config('amole.merchant_id') . "</MerchantKey><AccountNumber>$account_number</AccountNumber>";
        return $this->callAmole($this->data)['BODY_ServiceResponse']['Status'];

    }

    public function accountUnLock($customer_id, $pin, $account = "All")
    {

        $this->data = [
            'BODY_SourceTransID' => $this->uuid
        ];

        $this->data['BODY_ServiceRequest'] = "<Service>AccountUnLock</Service><KeyValue>$customer_id</KeyValue><MerchantKey>" . config('amole.merchant_id') . "</MerchantKey><AccountNumber>$account</AccountNumber><PIN>$pin</PIN><ApplicationID>" . config('amole.username') . "</ApplicationID>";
        return $this->callAmole($this->data)['BODY_ServiceResponse']['Status'];
    }

    public function pinSet($customer_id, $pin, $language = 'EN')
    {
        $this->data['BODY_ServiceRequest'] = "<Service>PINSet</Service><MobileNumber>$customer_id</MobileNumber><ApplicationID>" . config('amole.username') . "</ApplicationID><PIN>$pin</PIN><LanguageCode>$language</LanguageCode>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function appGetStatus($customer_id, $pin, $language = 'EN')
    {
        $this->data = [
            'BODY_SourceTransID' => $this->uuid
        ];

        $this->data['BODY_ServiceRequest'] = "<Service>AppStatusGet</Service><MerchantID>" . config('amole.merchant_id') . "</MerchantID><MobileNumber>$customer_id</MobileNumber><ApplicationID>" . config('amole.username') . "</ApplicationID>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function otpVerify($customer_id, $otp)
    {
        $this->data = [
            'BODY_SourceTransID' => $this->uuid
        ];

        $this->data['BODY_ServiceRequest'] = "<Service>OTPVerify</Service><MobileNumber>$customer_id</MobileNumber><OTP>$otp</OTP>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function sendSMS($customer_id, $message)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>SendSMS</Service><SendToMobile>$customer_id</SendToMobile><MessageText>$message</MessageText>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function weBirrLookup($bill_id){
        $this->data['BODY_ServiceRequest'] = "<Service>WeBirrBillLookup</Service><BillID>$bill_id</BillID>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function guzoGoLookup($pnr){
        $this->data['BODY_ServiceRequest'] = "<Service>GuzoGoPNRLookup</Service><SearchValue>$pnr</SearchValue>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function liyuBusLookup($ticket_no){
        $this->data['BODY_ServiceRequest'] = "<Service>LiyuBusLookup</Service><SearchValue>$ticket_no</SearchValue>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function uniCashEnterprisesLookup(){
        $this->data['BODY_ServiceRequest'] = "<Service>UniCashEnterprises</Service>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function uniCashLookup($enterp_code,$bill_id){
        $this->data['BODY_ServiceRequest'] = "<Service>UniCashBillLookup</Service><EnterpriseCode>$enterp_code</EnterpriseCode><SearchValue>$bill_id</SearchValue>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function derashBillersLookup(){
        $this->data['BODY_ServiceRequest'] = "<Service>DerashBillers</Service>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function derashLookup($biller_id, $bill_id){
        $this->data['BODY_ServiceRequest'] = "<Service>DerashBillLookup</Service><BillerID>$biller_id</BillerID><BillID>$bill_id</BillID>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function ethSwitchBillersLookup(){
        $this->data['BODY_ServiceRequest'] = "<Service>ETHSwitchBillers</Service>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function ethSwitchLookup($biller_id, $bill_id){
        $this->data['BODY_ServiceRequest'] = "<Service>ETHSwitchLookup</Service><BillerID>$biller_id</BillerID><CustomerKey></CustomerKey><BillKey>$bill_id</BillKey>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function etairFlygateLookup($pnr){
        $this->data['BODY_ServiceRequest'] = "<Service>PNRETFlyGateLookup</Service><SearchValue>$pnr</SearchValue>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function billServiceProviders($type = 'A', $active = 'Y')
    {

        $this->data['BODY_ServiceRequest'] = "<Service>BillServiceProviders</Service><Type>$type</Type><ActiveInd>$active</ActiveInd>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function billLookup($vendor_code, $value1, $value2 = '')
    {

        $this->data['BODY_ServiceRequest'] = "<Service>BillLookup</Service><BillerID>$vendor_code</BillerID><Value1>$value1</Value1><Value2>$value2</Value2>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function billServiceFee($vendor)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>BillServiceFee</Service><Vendor>$vendor</Vendor>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function dstvCatalog()
    {

        $this->data['BODY_ServiceRequest'] = "<Service>DStvCatalog</Service>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function dstvBillLookup($card_number)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>DStvBillLookup</Service><SmartCardNumber>$card_number</SmartCardNumber>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function canalBillLookup($renewal_number)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>CANALBillLookup</Service><RenewalNumber>$renewal_number</RenewalNumber>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }


    public function customerCall($customer_id,$reason,$device_id,$agent_flag)
    {
        if($agent_flag == true){
            $this->data['BODY_ServiceRequest'] = "<Service>CustomerCall</Service><MerchantID>".config('amole.merchant_id')."</MerchantID><KeyValue>".$customer_id."</KeyValue><Reason>".$reason."</Reason><USSDAgentPINReset>".$device_id."</USSDAgentPINReset>";
        }else{
            $this->data['BODY_ServiceRequest'] = "<Service>CustomerCall</Service><MerchantID>".config('amole.merchant_id')."</MerchantID><KeyValue>".$customer_id."</KeyValue><Reason>".$reason."</Reason>";
        }

        return $this->callAmole($this->data)['BODY_ServiceResponse'];

    }

    public function changePIN($customer_id, $pin, $new_pin, $cnew_pin)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>PINChange</Service><MerchantID>".config('amole.merchant_id')."</MerchantID><MobileNumber>".$customer_id."</MobileNumber><ApplicationID/><CurrentPIN>".$pin."</CurrentPIN><NewPIN>".$new_pin."</NewPIN><VerifyPIN>".$cnew_pin."</VerifyPIN>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function languageSet($customer_id, $language_code)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>LanguageSet</Service><KeyValue>".$customer_id."</KeyValue><LanguageCode>".$language_code."</LanguageCode>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

    public function agentDeviceInfo($customer_id)
    {

        $this->data['BODY_ServiceRequest'] = "<Service>AgentDeviceInfo</Service><SearchValue>".$customer_id."</SearchValue>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }


    public function OTPSend($customer_id,$otp='Y',$sms="N",$email="N")
    {

        $this->data['BODY_ServiceRequest'] = "<Service>OTPSend</Service><MobileNumber>".$customer_id."</MobileNumber><ReturnOTP>".$otp."</ReturnOTP><SendSMS>".$sms."</SendSMS><SendEmail>".$email."</SendEmail>";
        return $this->callAmole($this->data)['BODY_ServiceResponse'];
    }

}
