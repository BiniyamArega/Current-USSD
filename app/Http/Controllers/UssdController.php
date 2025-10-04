<?php

namespace App\Http\Controllers;

use App\Imports\LanguageMenuImport;
use App\Imports\UssdMenuImport;
use App\Models\Agent;
use App\Models\LanguageMenu;
use App\Models\UssdMenu;
use App\Models\UssdMessage;
use App\Models\UssdRequest;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Maatwebsite\Excel\Facades\Excel;
use Robin001\LaravelAmole\AmoleService;
use Robin001\LaravelAmole\Exception\CustomerNotFoundException;
use Robin001\LaravelAmole\Models\Customer;

class UssdController extends Controller
{

    public function incoming(Request $request, AmoleService $amoleService)
    {
        $content = trim($request->getContent());
        $xml_request= $request->getContent();
        logger($xml_request);

        $arr_request =   xmlrpc_decode($xml_request);
        $TransactionId = $arr_request[0]['TransactionId'] ?? '0';
        $transactionTime = $arr_request[0]['TransactionTime']->scalar ?? date('c', time());
        $MSISDN = UssdMenu::formatMSISDN($arr_request[0]['MSISDN'] ?? null);
        $USSDServiceCode = $arr_request[0]['USSDServiceCode'] ?? env("DEFAULT_NETWORK");
        $USSDRequestString = strval($arr_request[0]['USSDRequestString'] ?? '');
        $USSDResponse = $arr_request[0]['response'] ?? false;

        //logger(print_r($arr_request,true));
        logger("selected option: $USSDRequestString");


        if(!filter_var($USSDResponse,FILTER_VALIDATE_BOOLEAN)) { //New request
            $ussd_request = new UssdRequest();
            $ussd_request->network=env('DEFAULT_NETWORK');
            $ussd_request->msisdn=$MSISDN;
            $ussd_request->transaction_id=$TransactionId;
            $ussd_request->type='incoming';
            $ussd_request->ussd_code= $USSDServiceCode ?? env("USSD_CODE");;
            $ussd_request->level='';

            try {
                $ussd_request->save();
            }
            catch (\Exception $e){
                return UssdMenu::prepareUssdResponse($TransactionId,__('ussd.error'),'end');
            }

            $ussd_message = new UssdMessage();
            $ussd_message->request_id=$ussd_request->id;
            $ussd_message->save();


        } else { //Continuation or long ussd request like 3*3*4*2
            $ussd_request= UssdRequest::where('network','=',env('DEFAULT_NETWORK'))
                ->where('transaction_id','=',$TransactionId)
                ->first();
            if($ussd_request){//continuation

                $ussd_message = new UssdMessage();
                $ussd_message->request_id=$ussd_request->id;
                $ussd_message->message=$USSDRequestString;
                $ussd_message->save();
            }
            else{//new request with a long string

                $request_params = explode("*",$USSDRequestString);
                //create a new ussd request
                $ussd_request = new UssdRequest();
                $ussd_request->network=env('DEFAULT_NETWORK');
                $ussd_request->msisdn=$MSISDN;
                $ussd_request->transaction_id=$TransactionId;
                $ussd_request->type='incoming';
                $ussd_request->ussd_code= isset($USSDServiceCode) ?? env('USSD_CODE');
                $ussd_request->level='';
                $ussd_request->save();

                $ussd_message = new UssdMessage();
                $ussd_message->request_id=$ussd_request->id;
                $ussd_message->save();

                $response=UssdMenu::handleRequest($ussd_message->id);
                // iterate over the request params providing them as the request message
                foreach ($request_params as $request_param){
                    $ussd_message = new UssdMessage();
                    $ussd_message->request_id=$ussd_request->id;
                    $ussd_message->message=$request_param;
                    $ussd_message->save();

                    $response=UssdMenu::handleRequest($ussd_message->id);
                }
                $action="end";
                if($response['type']=='continue') {
                    $action="request";
                }
                return UssdMenu::prepareUssdResponse($TransactionId,$response['message'],$action);
            }
        }
        $response=UssdMenu::handleRequest($ussd_message->id);
        $action="end";



        if(!filter_var($USSDResponse,FILTER_VALIDATE_BOOLEAN)){//if this is a first request in the session USSDResponse=false
            try{
                //check if agent
                $agent = $amoleService->agentDeviceInfo($MSISDN);
                if($agent['AgentStatus']=="1"){
                    Agent::updateOrCreate(['sim_card_number'=>UssdMenu::formatMSISDN($agent['SIMCardNumber'])],[
                        'merchant_name'=>$agent['MerchantName'],
                        'merchant_name_short'=>$agent['MerchantNameShort'],
                        'device_id'=>$agent['DeviceID'],
                        'cash_till_number'=>$agent['CashTillNumber'],
                        'sim_card_number'=>UssdMenu::formatMSISDN($agent['SIMCardNumber']),
                        'active'=>$agent['Active'],
                        'agent_pin'=>Hash::make($agent['AgentPIN'])
                    ]);
                    $response = UssdMenu::goToLevel($ussd_request->id,env('AGENT_LOGIN'));
                }else{
                    // $response['message'] = __("ussd.not_agent");
                    $customer = $amoleService->customerGet($MSISDN);
                    Customer::updateOrcreate(['mobile_tel'=>$MSISDN],[
                        'mobile_tel'=>$MSISDN,
                        'first_name'=>$customer->firstName,
                        'second_name'=>$customer->secondName,
                        'email'=>$customer->email ?? '',
                        'city'=>$customer->city ?? '',
                        'address1'=>$customer->address1 ?? '',
                        'id_number'=>$customer->iDNumber ?? '',
                        'loyalty_id_number'=>$customer->loyaltyIDNumber ?? '',
                        'country'=>$customer->country ?? '',
                        'ext_key1'=>$customer->extKey1 ?? '',
                        'ext_key2'=>$customer->extKey2 ?? '',
                        'ext_key3'=>$customer->extKey2 ?? '',
                        'pin_status'=>true,
                        'language'=>$customer->language
                    ]);
                    if(isset($customer->fettanUSSD)){
                        if($customer->fettanUSSD=="Y"){
                            $response['message'] = __("ussd.greeting",["name"=>$customer->firstName]).'|'.$response['message'];
                        }
                        else{
                            $response = UssdMenu::goToLevel($ussd_request->id,env('REGISTER_EXISTING'));
                        }
                    }
                    else{
                        $response = UssdMenu::goToLevel($ussd_request->id,env('REGISTER_NEW'));
                    }
                }
                
            }
            catch (\Exception $ex){
                if($ex->getCode()==env('CUSTOMER_NOT_FOUND')){
                    $response =  UssdMenu::goToLevel($ussd_request->id,env('REGISTER_NEW'));
                    // return UssdMenu::prepareUssdResponse($TransactionId,__("ussd.not_agent"),'end');
                }else if(substr($ex->getMessage(),0,13)=="cURL error 28"){
                    logger($ex);
                    return UssdMenu::prepareUssdResponse($TransactionId,"Server timeout",'end');
                }
                else{
                    logger($ex);
                    return UssdMenu::prepareUssdResponse($TransactionId,$ex->getMessage(),'end');
                }

            }
        }

        if($response['type']=='continue') {
            $action="request";
        }
        return UssdMenu::prepareUssdResponse($TransactionId,$response['message'],$action);
    }


    public static function uploadDbFiles(){
         UssdMenu::truncate();
         LanguageMenu::truncate();
         Excel::import(new UssdMenuImport(), env("USSD_MENU_FILE_PATH"));
         Excel::import(new LanguageMenuImport(), env("LANGUAGE_MENU_FILE_PATH"));
         return response("Files imported Successfully");
    }

}
