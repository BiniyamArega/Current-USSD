<?php

namespace App\Http\Controllers;

use App\Models\Agent;
use App\Models\UssdMenu;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Robin001\LaravelAmole\AmolePay;
use Robin001\LaravelAmole\AmoleService;
use Robin001\LaravelAmole\KeshiLoanService;
use Robin001\LaravelAmole\Models\Account;
use Robin001\LaravelAmole\Models\AirtimeDenomination;
use Robin001\LaravelAmole\Models\AirtimeProvider;
use Robin001\LaravelAmole\Models\ContentCategory;
use Robin001\LaravelAmole\Models\ContentItem;
use Robin001\LaravelAmole\Models\ContentType;
use Robin001\LaravelAmole\Models\Customer;
use Robin001\LaravelAmole\Models\EwalletProviders;
use Robin001\LaravelAmole\Models\PaymentAction;
use Robin001\LaravelAmole\Models\TransferBank;
use Robin001\LaravelAmole\Models\Vendor;
use Robin001\LaravelAmole\Models\VendorItem;
use Robin001\LaravelAmole\Models\VendorDBiller;
use Robin001\LaravelAmole\Models\VendorEBiller;
use Robin001\LaravelAmole\Models\VendorEnterprise;

class AmoleController extends Controller
{
    protected $amoleService;
    protected $amolePay;
    protected $keshiLoanService;

    public function __construct(){
        $this->amoleService = new AmoleService();
        $this->amolePay =  new AmolePay();
        $this->keshiLoanService = new KeshiLoanService();
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     * @throws \Exception
     */
    public function getCustomer(Request $request){
        return response()->json($this->amoleService->customerGet($request->msisdn));
    }

    public function registerExisting(Request $request){

        if($request->pin!=$request->cpin){
            return response()->json(['session_continue'=>0,'response'=>__('ussd.pin_mismatch')]);
        }
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $ac = $this->amoleService->customerGet($msisdn);

        try{
        $response = $this->amoleService->pinSet($msisdn,$request->pin,$ac->language);
        if($response['PINStatus']=="Success"){

            Customer::updateOrcreate(['mobile_tel'=>$msisdn],[
                'mobile_tel'=>$msisdn,
                'first_name'=>$ac->firstName,
                'second_name'=>$ac->secondName,
                'email'=>$ac->email ?? '',
                'city'=>$ac->city ?? '',
                'address1'=>$ac->address1 ?? '',
                'id_number'=>$ac->iDNumber ?? '',
                'loyalty_id_number'=>$ac->loyaltyIDNumber ?? '',
                'country'=>$ac->country ?? '',
                'ext_key1'=>$ac->extKey1 ?? '',
                'ext_key2'=>$ac->extKey2 ?? '',
                'ext_key3'=>$ac->extKey2 ?? '',
                'pin_status'=>true,
                'language'=>$ac->language
            ]);

            return response()->json(['session_continue'=>0,'response'=>__('ussd.pinset_success'),'goto'=>env('MAIN_MENU')]);
        }
        else{
            return response()->json(['session_continue'=>0,'response'=>__('ussd.pinset_error')]);
        }
        }
        catch (Exception $ex){
            return response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function registerNew(Request $request){

        $gender =[1=>'M',2=>'F'];
        $language=[
            1=>'AM',
            2=>'OR',
            3=>'TG',
            4=>'EN'
        ];

        $customer =new \stdClass();
        $customer->mobile_tel=$request->is_agent==1?UssdMenu::formatMSISDN($request->customer_msisdn):UssdMenu::formatMSISDN($request->msisdn);
        $customer->first_name=$request->first_name;
        $customer->second_name=$request->surname;
        $customer->email=$request->email;
        $customer->city=$request->city;
        $customer->dob=$request->dob;
        $customer->gender=$gender[$request->gender];
        $customer->language=$language[$request->language];
        if($request->is_agent ==1){
            $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
            $customer->agent_device_id = $agent->device_id;
        }
        else
            $customer->agent_device_id = "";

        try{
            $this->amoleService->customerAdd($customer);
            if($request->is_agent==1)
                return response()->json(['session_continue'=>0,'response'=>__('ussd.self_register_success'),'goto'=>env('REGISTER_EXISTING')]);
            else
                return response()->json(['session_continue'=>0,'response'=>__('ussd.agent_register_success'),'goto'=>env('REGISTER_EXISTING')]);
        }
        catch (\Exception $ex){
            return response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }


    }

    public function getSourceAccounts(Request $request){
        $accounts = "";
        $account_id = "";
        $merchant_flag = "";
        if($request->is_agent==1){
            $merchant_flag = true;
            $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
            $account_id = $agent->device_id;
        }else{
            $merchant_flag = false;
            $account_id = UssdMenu::formatMSISDN($request->msisdn);
        }

        $accounts = $this->amoleService->accountGetAll($account_id,$merchant_flag);
        $db_accounts = Account::where('customer_id',$account_id)->select(['account_type_id','customer_id','account_number','status','account_open_date'])->get();

        if(count($accounts)!=count($db_accounts)){
            Account::updateCustomerAccounts($account_id,$accounts,$db_accounts);
        }else{
            Account::updateAccountChanges($account_id,$accounts);
        }

        if($request->option=='payment'){
            $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')
                            ->where('customer_id',$account_id)->where('usage_type','O')->orderBy('account_type_id','asc')->get();
        }elseif($request->option=='transfer'){
            $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')
                            ->where('customer_id',$account_id)->where('transfer_out',1)->orderBy('account_type_id','asc')->get();
        }elseif($request->option=='lock'){
            $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')
                            ->where('customer_id',$account_id)->where('status',"Active")->orderBy('account_type_id','asc')->get();
        }elseif($request->option=='locked'){
            $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')
                            ->where('customer_id',$account_id)->where('status',"Locked")->orderBy('account_type_id','asc')->get();
        }elseif($request->option=='all'){
            $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')
                            ->where('customer_id',$account_id)->orderBy('account_type_id','asc')->get();
        }

        $response = "";
        $display_order = 1;
        foreach($accounts as $account){
            $response.=$display_order.". ".$account->short_name."[".$account->account_number."]|";
            $display_order++;
        }
        if($response == ""){
            return response()->json(['session_continue'=>1,'response'=>__('ussd.no_source')]);
        }elseif($request->option=='all'){
            return response()->json(['session_continue'=>1,'response'=>__('ussd.all_source',['source_account'=>$response])]);
        }elseif($request->option=='payment'){
            return response()->json(['session_continue'=>1,'response'=>__('ussd.payment_source',['source_account'=>$response])]);
        }elseif($request->option=='transfer'){
            return response()->json(['session_continue'=>1,'response'=>$response]);
        }elseif($request->option=='lock'){
            return response()->json(['session_continue'=>1,'response'=>__('ussd.lock_source',['source_account'=>$response])]);
        }elseif($request->option=='locked'){
            return response()->json(['session_continue'=>1,'response'=>__('ussd.unlock_source',['source_account'=>$response])]);
        }
    }

    public function getDestinationAccounts(Request $request){
        $accounts = "";
        $account_id = "";
        if($request->is_agent==1){
            $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
            $account_id = $agent->device_id;
        }else{
            $account_id = UssdMenu::formatMSISDN($request->msisdn);
        }

        $prev_selected = ((int)$request->source_account)-1;

        $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')
                            ->where('customer_id',$account_id)->where('transfer_out',1)->orderBy('account_type_id','asc')->get()->toArray();
        array_splice($accounts, $prev_selected, 1);
                            
        $response = "";
        $display_order = 1;
        foreach($accounts as $account){
            $response.=$display_order.". ".$account["short_name"]."[".$account["account_number"]."]|";
            $display_order++;
        }

        return response()->json(['session_continue'=>1,'response'=>$response]);
    }

    // public function getAccounts(Request $request){

    //     if($request->continue_key == env('CANCEL_DIGIT')){
    //         return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
    //     }
        
    //     $accounts = "";
    //     $account_id = "";
    //     $merchant_flag = '';
    //     if($request->is_agent==1){
    //         $merchant_flag = true;
    //         $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
    //         $account_id = $agent->device_id;
    //     }else{
    //         $merchant_flag = false;
    //         $account_id = UssdMenu::formatMSISDN($request->msisdn);
    //     }
    //     $accounts = $this->amoleService->accountGetAll($account_id,$merchant_flag);
    //     $db_accounts = Account::where('customer_id',$account_id)->select(['account_type_id','customer_id','account_number','status','account_open_date'])->get();

    //     if(count($accounts)!=count($db_accounts)){
    //         Account::updateCustomerAccounts($account_id,$accounts,$db_accounts);
    //     }

    //     $accounts = Account::where('customer_id',$account_id)->with('account_type')->orderBy('account_type_id','asc')->get();
    //     $response = "";
    //     // $display_order = 1;
    //     foreach($accounts as $account){
    //         $response.=$account->account_type_id.". ".$account->account_type->short_name."[".$account->account_number."]|";
    //         // $display_order++;
    //     }
    //     return response()->json(['session_continue'=>1,'response'=>$response]);
    // }

    // public function accountBalance(Request $request){
    //     $account_id = '';
    //     $account = '';
    //     $merchant_flag = '';
    //     try {
    //     if($request->is_agent==1){
    //         $merchant_flag = false;
    //         $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
    //         $account_id = $agent->device_id;
    //     }else{
    //         $merchant_flag = false;
    //         $account_id = UssdMenu::formatMSISDN($request->msisdn);
    //     }


    //     if (isset($request->account)) {
    //         $accounts = Account::where('customer_id',$account_id)->get();
    //         $account = $accounts[((int)$request->account)-1];
    //     }

    //     $balance = $this->amoleService->accountGet($account->account_number,$merchant_flag);
    //     $response = $balance->name . "|Acc #:" . $balance->accountNumber . "|Cust ID: " . $request->msisdn . "|Bal:" . $balance->availableBalance . "ETB";
    //     return response()->json(['session_continue' => 0, 'response' => $response]);
    //     }
    //     catch(\Exception $ex){
    //         return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
    //     }
    // }

    public function last5Transastions(Request $request){
        $account_id = '';
        $account = '';
        $merchant_flag = '';
        try {
            if($request->is_agent==1){
                $merchant_flag = false;
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
                $account_id = $agent->device_id;
                $accounts = $this->amoleService->accountGetAll($account_id,true);
                $db_accounts = Account::where('customer_id',$account_id)->select(['account_type_id','customer_id','account_number','status','account_open_date'])->get();
            }else{
                $merchant_flag = false;
                $account_id = UssdMenu::formatMSISDN($request->msisdn);
                $accounts = $this->amoleService->accountGetAll($account_id,$merchant_flag);
                $db_accounts = Account::where('customer_id',$account_id)->select(['account_type_id','customer_id','account_number','status','account_open_date'])->get();
            }
            

            if(count($accounts)!=count($db_accounts)){
                Account::updateCustomerAccounts($account_id,$accounts,$db_accounts);
            }
            if (isset($request->last_trans)) {
                if (isset($request->source_account)) {
                    $accounts = Account::where('customer_id',$account_id)->get();
                    $account = $accounts[((int)$request->source_account)-1];
                }else{
                    $account = Account::where('customer_id', $account_id)->first();
                }
            }
            $account_detail = $this->amoleService->accountGet($account->account_number,$merchant_flag);

            $transactions = $account_detail->last5Trans;
            if(isset($request->last_trans_detail)){
                $trans_detail = '';
                $index = 1;
                foreach($transactions as $transaction){
                    if($index == (int)$request->last_trans_detail){
                        $trans_detail = $transaction;
                        logger($transaction);
                        break;
                    }
                    $index++;
                }
                $response = __('ussd.last5_trans_detail',['trans_refno'=>$trans_detail->transRefNo,'date'=>$trans_detail->transDate,'desc'=>$trans_detail->transDesc,'amount'=>$trans_detail->amount]);
                return response()->json(['session_continue' => 0, 'response' => $response]);
            }else{
                $trans_report = '';
                $index = 1;
                foreach($transactions as $transaction){
                    $trans_report = $trans_report."|".$index.": " . $transaction->amount." (".$transaction->transDate.")";
                    $index++;
                }
                $response = __('ussd.last5_trans',['last5_trans'=>$trans_report]);
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }
        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }
    }

    public function eWalletProviders(Request $request){
        $ewallet_providers = EwalletProviders::all();
        $response = "";
        foreach ($ewallet_providers as $ewallet_provider){
                $response .= $ewallet_provider->display_order.". ".$ewallet_provider->provider_short_name."|";
        }
        return response()->json(['session_continue'=>1,'response'=>$response]);
    }

    public function walletTransfer(Request $request){
        $ewallet_provider = EwalletProviders::where('display_order',$request->wallet_provider)->First();
        if(!isset($request->confirm)){//display confirmation message
            if($ewallet_provider->vendor_code == "TELEBIRR"){
                $customer_name = $this->amoleService->transferP2PLookup($request->destination_account, $ewallet_provider->vendor_code);
            }else{
                $customer_name = $this->amoleService->nameLookup($request->destination_account);
            }
            $message = __('ussd.confirm_transfer',['amount'=>$request->amount,'recipient'=>$customer_name["Name"]]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        $sender = UssdMenu::formatMSISDN($request->msisdn);
        $recipient = UssdMenu::formatMSISDN($request->destination_account);
        try {
            if($ewallet_provider->vendor_code == "TELEBIRR"){
                $transfer = $this->amoleService->telebirrTransfer($sender, $request->pin, $recipient, $request->amount);
                $ref_num = $transfer['HDR_ReferenceNumber'];
                $conf_num = $transfer['BODY_ServiceResponse']['ConfirmationNumber'];
                $balance = $transfer['BODY_ServiceResponse']['SourceNewBalance'];
                $telebirr_ref_num = $transfer['BODY_ServiceResponse']['TelebirrRefNo'];
                $response = __('ussd.telebirr_success',['ref_num'=>$ref_num,'conf_num'=>$conf_num,'balance'=>$balance,'telebirr_ref_num'=>$telebirr_ref_num]);
            }else{
                $transfer = $this->amoleService->transferP2P($sender, $request->pin, $recipient, $request->amount);
                $ref_num = $transfer['HDR_ReferenceNumber'];
                $conf_num = $transfer['BODY_ServiceResponse']['ConfirmationNumber'];
                $balance = $transfer['BODY_ServiceResponse']['SourceNewBalance'];
                $response = __('ussd.send_success',['ref_num'=>$ref_num,'conf_num'=>$conf_num,'balance'=>$balance]);
            }

            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(\Exception $ex){
            logger($ex);
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function transferFunds(Request $request){

        if(!isset($request->confirm)){//display confirmation message
            if(isset($request->dest_account_choice)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('transfer_out',1)->get()->toArray();
                array_splice($accounts, ((int)$request->source_account)-1, 1);
                $dest_account = $accounts[((int)$request->dest_account_choice)-1];
                $message = __('ussd.confirm_transfer',['amount'=>$request->amount,'recipient'=>$dest_account["short_name"].'['.$dest_account["account_number"].']']);
            }else{
                if(isset($request->destination_bank)){
                    $bank = TransferBank::where('id',$request->destination_bank)->firstOrFail();
                    $customer_name = $this->amoleService->nameLookup($request->destination_account,$bank->bank_id);
                }else{
                    $customer_name = $this->amoleService->nameLookup($request->destination_account);
                }
                $message = __('ussd.confirm_transfer',['amount'=>$request->amount,'recipient'=>$customer_name["Name"]]);
            }
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        try {
            $src_account = '';
            $dest_account = '';
            $pin = $request->pin??'';
            $bank_id = '';
            if($request->option=='own_account'){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('transfer_out',1)->get();
                $src_account = $accounts[((int)$request->source_account)-1]->account_number;
    
                $accts = $accounts->toArray();
                array_splice($accts, ((int)$request->source_account)-1, 1);
                $dest_account = $accts[((int)$request->dest_account_choice)-1]["account_number"];
            }else if($request->option=='this_bank'){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('transfer_out',1)->get();
                $src_account = $accounts[((int)$request->source_account)-1]->account_number;
                $dest_account = $request->destination_account;
            }else if($request->option=='other_bank'){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('transfer_out',1)->get();
                $src_account = $accounts[((int)$request->source_account)-1]->account_number;
                $bank = TransferBank::where('id',$request->destination_bank)->firstOrFail();
                $bank_id = $bank->bank_id;
                $dest_account = $request->destination_account;
            }


            if($request->option=='own_account'||$request->option=='this_bank'){
                $transfer = $this->amoleService->transfer($src_account, $dest_account, $pin, $request->amount, $bank_id);
                $ref_num = $transfer['HDR_ReferenceNumber'];
                $conf_num = $transfer['BODY_ServiceResponse']['ConfirmationNumber'];
                $src_account_name = $transfer['BODY_ServiceResponse']['SourceAccountName'];
                $src_balance = $transfer['BODY_ServiceResponse']['SourceNewBalance'];
                $dest_account_name = $transfer['BODY_ServiceResponse']['DestAccountName'];
                $dest_balance = $transfer['BODY_ServiceResponse']['DestNewBalance'];

                $response = __('ussd.transfer_success1',['ref_num'=>$ref_num,'conf_num'=>$conf_num,'src_acc'=>$src_account_name,'src_balance'=>$src_balance,'dest_acc'=>$dest_account_name,'dest_balance'=>$dest_balance]);
            }elseif($request->option=='other_bank'){
                $transfer = $this->amoleService->transfer($src_account, $dest_account, $pin, $request->amount, $bank_id);
                $ref_num = $transfer['HDR_ReferenceNumber'];
                $conf_num = $transfer['BODY_ServiceResponse']['ConfirmationNumber'];
                $src_account_name = $transfer['BODY_ServiceResponse']['SourceAccountName'];
                $src_balance = $transfer['BODY_ServiceResponse']['SourceNewBalance'];
                $ext_bank_refno = $transfer['BODY_ServiceResponse']['ExtBankRefNo'];

                $response = __('ussd.transfer_success2',['ref_num'=>$ref_num,'conf_num'=>$conf_num,'src_acc'=>$src_account_name,'src_balance'=>$src_balance,'extbankrefno'=>$ext_bank_refno]);
            }
            
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch (\Exception $e){
            logger($e);
            return response()->json(['session_continue' => 0, 'response' => $e->getMessage()]);
        }
    }

    public function destinationBanks(Request $request){
        $destination_banks = $this->amoleService->transferBanks()['Banks'];
        logger("Destination Banks = ");
        logger($destination_banks);
        if (count($destination_banks) != TransferBank::all()->count()) {
            DB::statement("SET foreign_key_checks=0");
            TransferBank::truncate();
            DB::statement("SET foreign_key_checks=1");
        }
        $index = 1;
        foreach($destination_banks as $detination_bank){
            TransferBank::updateOrcreate(['id'=>$index],[
                'bank_name'=>$detination_bank['Name'],
                'bank_id'=>$detination_bank['BankID'],
                'institution_id'=>$detination_bank['InstitutionID'],
                'transfer_enabled'=>$detination_bank['TransferEnabled'],
            ]);
            $index++;
        }
        
        $banks = TransferBank::all();

        $pages = [];
        $page = '';
        foreach ($banks as $bank) {
            $menu_item = $bank->id . ". " . $bank->bank_name . "|";
            if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                array_push($pages, $page);
                $page = '';
                $page .= $menu_item;
            } else {
                $page .= $menu_item;
            }
        }
        if($page != ''){
            array_push($pages, $page);
        }

        $response = '';
        if(count($pages)==1){
            $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
        }elseif(count($pages)!=1 && $request->page==1){
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
        }elseif(count($pages)==$request->page){
            $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }else{
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }
        $message = __('ussd.banks_list',['banks'=>$response]);
        return response()->json(['session_continue'=>1,'response'=>$message]);
    }

    public function makePayment(Request $request){


        $customer_id = UssdMenu::formatMSISDN($request->destination_account);
        $amount = $request->amount;

        if(strval($request->payment_action)==PaymentAction::DEPOSIT){
            $customer = $this->amoleService->customerGet($customer_id);
            $customer_name = $customer->firstName." ".$customer->secondName;
            $message = __('ussd.cashin_confirm',['amount'=>$amount,'recipient'=>$customer_name]);
            $description = "CASH-IN through USSD Agency Banking";
            $trx_type = "CASH-IN";
            $request->pin=null;
        }
        elseif(strval($request->payment_action)==PaymentAction::WITHDRAWAL){
            try{
                $customer = $this->amoleService->customerGet($customer_id);
            }catch(\Exception $e){
                $customer = $this->amoleService->customerGet($customer_id);
                return response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
            }
            $customer_name = $customer->firstName." ".$customer->secondName;
            $message = __('ussd.cashout_confirm',['amount'=>$amount,'recipient'=>$customer_name]);
            $description = "CASH-OUT through USSD Agency Banking";
            $trx_type = "CASH-OUT";
        }
        else{
            $message = __('ussd.confirm_send',['amount'=>$amount,'recipient'=>$customer_id]);
            $description = "Payment from USSD Agency Banking";
            $trx_type = "AGENT TRANSACTION";
        }


        if(!isset($request->confirm)){//display confirmation message
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try {
            $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
            $add_info=['BODY_AdditionalInfo5'=>$agent->device_id];

            $response = $this->amolePay->makePayment(
                $customer_id,
                $request->amount,
                $request->payment_action,
                $request->pin,
                $description,
                $add_info
            );
            return response()->json(['session_continue' => 0, 'response' => __('ussd.cashinout_success',['type'=>$trx_type,'amount'=>$amount,'recipient'=>$customer_id,'ref_num'=>$response->hdrReferenceNumber])]);

        }
        catch(\Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function payMerchant(Request $request){

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_merchant',['amount'=>$request->amount,'recipient'=>$request->merchant_id]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }
        if(isset($request->source_account)){
            $accounts = Account::where('customer_id',$request->msisdn)->get();
            $customer_account = $accounts[((int)$request->source_account)-1];
        }

        try {

            if($request->merchant_id=='KIDAMEMART'){
                $response = $this->amolePay->payMerchant(
                    $request->msisdn,
                    $request->amount,
                    $request->merchant_id,
                    $request->pin,
                    __FUNCTION__,
                    'KIDAMEMART',
                    'KIDAMEMART'
                );
            }
            else{
                $response = $this->amolePay->payMerchant(
                    $request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,
                    $request->amount,
                    $request->merchant_id,
                    $request->pin,
                    __FUNCTION__,
                );
            }

            return response()->json(['session_continue' => 0, 'response' => __('ussd.merchant_success',['amount'=>$request->amount,'merchant_id'=>$request->merchant_id,'ref_num'=>$response->hdrReferenceNumber])]);
        }
        catch (\Exception $e){
            return response()->json(['session_continue' => 0, 'response' => $e->getMessage()]);
        }

    }

    public function payBills(Request $request){

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_payment',['amount'=>$request->amount,'recipient'=>$request->merchant_id]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        return response()->json(['session_continue'=>0,'response'=>__FUNCTION__]);
    }

    public function airtimeDenominations(Request $request){
        $airtime_inventory = $this->amoleService->airtimeInventory()['AirtimeInventory'];
        if (count($airtime_inventory) != AirtimeDenomination::all()->count()) {
            DB::statement("SET foreign_key_checks=0");
            AirtimeDenomination::truncate();
            DB::statement("SET foreign_key_checks=1");
        }
        $index = 1;
        foreach($airtime_inventory as $inventory_val){
            AirtimeDenomination::updateOrcreate(['id'=>$index],[
                'denomination'=>$inventory_val['Denomination'],
                'count'=>$inventory_val['Count']
            ]);
            $index++;
        }
        
        $denominations = AirtimeDenomination::all();
        $response = "Select denomination or enter Amount";
        foreach ($denominations as $denomination){
            if($denomination->count > 0){
                $response .= "|".$denomination->id.". ".$denomination->denomination." ETB";
            }
        }
        return response()->json(['session_continue'=>1,'response'=>$response]);

    }

    public function airtimeProviders(Request $request){
        $providers = AirtimeProvider::all();
        $response = '';
        logger($providers);
        foreach($providers as $provider){
            $response .= $provider->id.". ".$provider->vendor_name."|";
        }
        
        return response()->json(['session_continue'=>1,'response'=>$response]);
    }

    public function airtimeTopUp(Request $request){
        //airtime amount from customer
        $amount=$request->amount;
        
        $recipient = $request->recipient_msisdn ?? $request->msisdn;
        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_airtime',['amount'=>$amount,'recipient'=>$recipient]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        try{
            $add_info['BODY_AdditionalInfo2']=$recipient;
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
                $add_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->provider)){
                $provider = AirtimeProvider::where('id',$request->provider)->firstOrFail();
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $vendor_account = $provider->vendor_account??'ETC';
            $topup_type = $vendor_account != 'ETC' ? 'R' : 'B';
            $response = $this->amolePay->airtimeTopUp(
                $request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,
                $amount,
                $add_info,
                $request->pin,
                $vendor_account,
                $topup_type
            );
        //  return [$response->hdrReferenceNumber];
            return response()->json(['session_continue'=>0,'response'=>__('ussd.airtime_success',['amount'=>$amount,'ref_num'=>$response->hdrReferenceNumber,'recipient'=>$recipient])]);
        }
        catch (\Exception $ex){
            logger($ex);
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }
    }

    public function airtimeGetPIN(Request $request){
        return $this->amoleService->airtimeGetPIN($request->reference_number);
    }

    public function contentGetTypes(Request $request){
        try {
            $msisdn = UssdMenu::formatMSISDN($request->msisdn);
            $customer = Customer::where('mobile_tel', $msisdn)->first();
            $types = $this->amoleService->contentGetTypes()['BODY_ServiceResponse']['ContentTypes'];
            if (count($types) != ContentType::all()->count()) {
                DB::statement("SET foreign_key_checks=0");
                ContentType::truncate();
                DB::statement("SET foreign_key_checks=1");
            }
            $order = 1;
            foreach ($types as $type) {
                ContentType::updateOrcreate(['id'=> $order],[
                    'display_order' => $order,
                    'name' => $type['Name'],
                    'content_type_id' => $type['ContentTypeID']
                ]);
                $order++;
            }
            $db_content_types = ContentType::orderBy('display_order')->get();

            $pages = [];
            $page = '';
            foreach ($db_content_types as $content_types) {
                $menu_item = $content_types->display_order . ". " . $content_types->name . "|";
                if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                    array_push($pages, $page);
                    $page = '';
                    $page .= $menu_item;
                } else {
                    $page .= $menu_item;
                }
            }
            if($page != ''){
                array_push($pages, $page);
            }

            $response = '';
            if(count($pages)==1){
                $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
            }elseif(count($pages)!=1 && $request->page==1){
                $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
            }elseif(count($pages)==$request->page){
                $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
            }else{
                $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
            }
            return response()->json(['session_continue' => 1, 'response' => $response]);
        }
        catch (Exception $ex){
            logger($ex);
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }
    }

    public function contentGetCat(Request $request){
        try {
            $msisdn = UssdMenu::formatMSISDN($request->msisdn);
            $customer = Customer::where('mobile_tel', $msisdn)->first();
            $type = ContentType::where('display_order', $request->content_type)->first();
            $categories = $this->amoleService->contentGetCat($type->content_type_id)['BODY_ServiceResponse']['Categories'];

            if (count($categories) != $type->categories->count()) {
                DB::statement("SET foreign_key_checks=0");
                ContentCategory::where('content_type_id',$type->id)->delete();
                DB::statement("SET foreign_key_checks=1");
            }
            $order = 1;
            foreach ($categories as $category) {
                ContentCategory::updateOrcreate(['display_order' => $order,'content_type_id' => $type->id],[
                    'display_order' => $order,
                    'name' => $category['Name'],
                    'category_id' => $category['CategoryID'],
                    'location' => $category['Location'],
                    'event_begin' => Carbon::parse($category['EventBegin']),
                    'event_end' => Carbon::parse($category['EventEnd']),
                    'content_type_id' => $type->id
                ]);
                $order++;
            }
            $db_categories = ContentCategory::where('content_type_id', $type->id)->orderBy('display_order','asc')->get();

            $pages = [];
            $page = '';
            foreach ($db_categories as $category) {
                $menu_item = $category->display_order . ". " . $category->name . "|";
                if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                    array_push($pages, $page);
                    $page = '';
                    $page .= $menu_item;
                } else {
                    $page .= $menu_item;
                }
            }
            if($page != ''){
                array_push($pages, $page);
            }

            $response = '';
            if(count($pages)==1){
                $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
            }elseif(count($pages)!=1 && $request->page==1){
                $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
            }elseif(count($pages)==$request->page){
                $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
            }else{
                $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
            }
            return response()->json(['session_continue' => 1, 'response' => $response]);
        }
        catch (Exception $ex){
            logger($ex);
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }
    }

    public function contentGetItems(Request $request){
            $msisdn = UssdMenu::formatMSISDN($request->msisdn);
            $customer = Customer::where('mobile_tel', $msisdn)->first();
            $type = ContentType::where('display_order', $request->content_type)->first();
            $category = ContentCategory::where('display_order', $request->content_category)->where('content_type_id', $type->id)->first();


            try{
                $items = $this->amoleService->contentGetItems($category->category_id)['BODY_ServiceResponse']['ContentItems'];
            }
            catch(\Exception $ex){
                return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
            }

            if (count($items) != $category->items->count()) {
                DB::statement("SET foreign_key_checks=0");
                ContentItem::where('content_category_id',$category->id)->delete();
                DB::statement("SET foreign_key_checks=1");
            }
            $order = 1;
            foreach ($items as $item) {
                ContentItem::updateOrcreate(['display_order' => $order,'content_category_id' => $category->id],[
                    'display_order' => $order,
                    'name' => $item['Name'],
                    'content_item_id' => $item['ItemID'],
                    'item_price' => $item['ItemPrice'],
                    'content_category_id' => $category->id
                ]);
                $order++;
            }

            $db_items = ContentItem::where('content_category_id', $category->id)->orderBy('display_order','asc')->get();

            $pages = [];
            $page = '';
            foreach ($db_items as $items) {
                $menu_item = $items->display_order . ". " . $items->name . "|";
                if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                    array_push($pages, $page);
                    $page = '';
                    $page .= $menu_item;
                } else {
                    $page .= $menu_item;
                }
            }
            if($page != ''){
                array_push($pages, $page);
            }

            $response = '';
            if(count($pages)==1){
                $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
            }elseif(count($pages)!=1 && $request->page==1){
                $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
            }elseif(count($pages)==$request->page){
                $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
            }else{
                $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
            }

            return response()->json(['session_continue' => 1, 'response' => $response]);

    }

    public function ticketPayment(Request $request){

        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $customer = Customer::where('mobile_tel', $msisdn)->first();
        $type = ContentType::where('display_order', $request->content_type)->first();
        $category = ContentCategory::where('display_order', $request->content_category)->where('content_type_id', $type->id)->first();
        $item = ContentItem::where('display_order',$request->content_item)->where('content_category_id',$category->id)->first();

        $additional_info=[
            'BODY_AdditionalInfo1'=>'CONTENT',
            'BODY_AdditionalInfo2'=>$item->content_item_id,
            'BODY_AdditionalInfo3'=>intval($request->quantity),
            'BODY_AdditionalInfo4'=>($request->is_agent==1?$request->destination_account:$msisdn),//receiver mobile number

        ];

        if($request->is_agent==1){
            $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
            $additional_info['BODY_VendorAccount']=$agent->device_id;
        }

            try{
                $itemCost = $this->amoleService->contentCalc($item->content_item_id,$request->quantity)['BODY_ServiceResponse'];
               // $amount = number_format($itemCost['TotalPayment'],2);
                $fee = number_format($itemCost['Fee1'],2)+number_format($itemCost['Fee2'],2);
                $unitPrice = number_format($itemCost['UnitPrice'],2);
                //$bill = $this->amolePay->billLookup($msisdn,$additional_info);
                //$amount = number_format($bill->bodyAmount,2);
                $amount = number_format(($fee+$unitPrice)*$request->quantity,2);

            }
            catch(\Exception $ex){
                return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
            }


        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_ticket',['item'=>$item->name,'category'=>$category->name,
                'amount'=>$amount,
                'quantity'=>$request->quantity,
                'fees'=>$fee,
                'unit_price'=>$unitPrice]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        if(isset($request->source_account)){
            $accounts = Account::where('customer_id',$request->msisdn)->get();
            $customer_account = $accounts[((int)$request->source_account)-1];
        }

        try{
            
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->destination_account":$customer_account->account_number,$amount,$request->is_agent==0 ? $request->pin:null,$additional_info);
            $response=__('ussd.ticket_success',['item'=>$item->name,'category'=>$category->name,'amount'=>$amount,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function contentGetItemPrice(Request $request){
        return $this->amoleService->contentGetItemPrice($request->item_id);
    }

    public function contentCalc(Request $request){
       return $this->amoleService->contentCalc($request->item_id,$request->quantity);
    }

    public function billServiceProviders(Request $request){

        $customer_id = $request->msisdn;

        $response = $this->amoleService->billServiceProviders();
        return $response;
        return response()->json(['session_continue'=>0,'response'=>$response]);
    }

    public function billServiceFee(Request $request){

        $customer_id = $request->msisdn;
        $vendor = $request->vendor_code;
        $response = $this->amoleService->billServiceFee($vendor);
        return $response;
        return response()->json(['session_continue'=>0,'response'=>$response]);
    }

    public function billLookUp(Request $request){

        $customer_id = $request->msisdn;
        $vendor_code = $request->vendor_code;
        $account = $request->account_number;
        $product_code = $request->product_code;
        $response = $this->amoleService->billLookup($vendor_code,$account,$product_code);
        return $response;
        return response()->json(['session_continue'=>0,'response'=>$response]);
    }

    public function dstvCatalog(Request $request){
        $catalog =  $this->amoleService->dstvCatalog()['DStvCatalog'];
        $vendor = Vendor::where('vendor_code',Vendor::DSTV)->first();
        $items = VendorItem::where('vendor_code',$vendor->id)->get();

        if(count($catalog)!=count($items)){
            VendorItem::where('vendor_code',$vendor->id)->delete();
        }
        $display_order=1;
        foreach($catalog as $product){
            VendorItem::updateOrcreate(['vendor_code'=>$vendor->id,'display_order'=>$display_order],[
                'vendor_code'=>$vendor->id,
                'display_order'=>$display_order,
                'name'=>$product['Product'],
                'code'=>$product['ProductCode'],
                'monthly_price'=>$product['MonthlyPrice'],
                'yearly_price'=>$product['YearlyPrice']

            ]);
            $display_order++;
        }

        $catalog = VendorItem::where('vendor_code',$vendor->id)->orderBy('display_order','asc')->get();

        $pages = [];
        $page = '';
        foreach ($catalog as $items) {
            $menu_item = $items->display_order . ". " . $items->name . "|";
            if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                array_push($pages, $page);
                $page = '';
                $page .= $menu_item;
            } else {
                $page .= $menu_item;
            }
        }
        if($page != ''){
            array_push($pages, $page);
        }

        $response = '';
        if(count($pages)==1){
            $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
        }elseif(count($pages)!=1 && $request->page==1){
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
        }elseif(count($pages)==$request->page){
            $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }else{
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }
        return response()->json(['session_continue'=>1,'response'=>$response]);
    }

    public function dstvBillLookup(Request $request){
        $additional_info=[
            'BODY_AdditionalInfo1'=>Vendor::DSTV,
            'BODY_VendorAccount'=>$request->card_number,//dstv account number
        ];
        $additional_info['BODY_AdditionalInfo2']=$request->product;
        $additional_info['BODY_AdditionalInfo3']=$request->quantity;
        $bill = $this->amolePay->billLookup($request->msisdn,$additional_info);

        return [$bill];

    }

    public function dstvPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $card_number = $request->card_number;
        $quantity = $request->quantity ??1;
        $amount = number_format($request->amount??0,2);
        $vendor = Vendor::where('vendor_code',Vendor::DSTV)->first();

        $additional_info=[
            'BODY_AdditionalInfo1'=>Vendor::DSTV,
            'BODY_VendorAccount'=>$card_number,//dstv account number
        ];


        try{
           //$this->dstvCatalog();//update the dstv catalog in the db
            //$fee = number_format($this->amoleService->billServiceFee(Vendor::DSTV)['ServiceFee'],2);
            $bill = $this->amoleService->dstvBillLookUp($card_number);
            $fee = number_format($bill['ServiceFee'],2);
            $customer_name = $bill['Line1']."(".$card_number.")";
            $package = $bill['Line3'];
            //Amount based no  option
            switch($request->option){
                case "current_bill":
                    $amount = number_format($bill['AmountDue'],2);
                    $additional_info['BODY_AdditionalInfo3']=$quantity;
                    $totalCost = number_format(($amount*$quantity)+$fee,2);
                    break;
                case "change_package":
                    $product = VendorItem::where('display_order',$request->product_code)->where('vendor_code',$vendor->id)->first();
                    $amount = number_format($product['monthly_price'],1);
                    $totalCost = number_format(($quantity*$amount)+$fee,2);
                    $package = $product['name'];
                    $additional_info['BODY_AdditionalInfo2']=$product['code'];
                    $additional_info['BODY_AdditionalInfo3']=$quantity;
                    break;
                case "specific_amount":
                    $totalCost = ($amount*$quantity)+$fee;
                    $product =
                    $additional_info['BODY_AdditionalInfo2']="PAY";
                    break;
                case "BOX":
                    $package = "Box Office";

                    $additional_info['BODY_AdditionalInfo2']="BOX";
                    $bo_bill = $this->amolePay->billLookUp($msisdn,$additional_info);
                    $amount = number_format($bo_bill->bodyAmount);
                    $totalCost=$amount+$fee;
                    break;
                case "PVR":
                    $package = "PVR Access Service";
                    $quantity = $request->quantity;
                    $product = VendorItem::where('code',"premhd")->where('vendor_code',$vendor->id)->first();
                    $amount = $product['monthly_price'];
                    $totalCost = ($quantity*$amount)+$fee;
                    $package = $product['name'];
                    $additional_info['BODY_AdditionalInfo2']="PVR";
                    $additional_info['BODY_AdditionalInfo3']=$quantity;
                    break;
            }


        }
        catch(\Exception $ex){
        logger($ex);
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_dstv',['name'=>$customer_name,'item'=>$package,'amount'=>number_format($amount,2),'total'=>number_format($totalCost,2),'fees'=>number_format($fee,2),'quantity'=>$quantity]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }

            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,number_format($totalCost),$request->is_agent==0 ? $request->pin:null,$additional_info);
            $response=__('ussd.dstv_success',['name'=>$customer_name,'item'=>$package,'amount'=>$totalCost,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            logger($ex);
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function canalBillLookup(Request $request){
        $bill = $this->amoleService->canalBillLookup($request->renewal_number);
        $amount_due = $bill['AmountDue'];
        $service_fee = $bill['ServiceFee'];
        $total_payment = $bill['TotalPayment'];
        $package = $bill['Package'];
        return $bill;

    }

    public function canalPayment(Request $request){

        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $renewal_number = $request->renewal_number;


        try{

            $bill = $this->amoleService->canalBillLookup($renewal_number);
            $amount_due = $bill['AmountDue'];
            $service_fee = $bill['ServiceFee'];
            $total_payment = $bill['TotalPayment'];
            $package = $bill['Package'];
            //return $bill;

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_canal',['package'=>$package,'amount'=>$total_payment,'fees'=>$service_fee]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

        $additional_info=[
            'BODY_AdditionalInfo1'=>Vendor::CANAL,
            'BODY_VendorAccount'=>$renewal_number,//canal+ renewal number

        ];
        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.canal_success',['package'=>$package,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function ethSwitchBillers(Request $request){
        $bill_providers = $this->amoleService->ethSwitchBillersLookup()['ETHSwitchBillers'];
        if (count($bill_providers) != VendorEBiller::all()->count()) {
            DB::statement("SET foreign_key_checks=0");
            VendorEBiller::truncate();
            DB::statement("SET foreign_key_checks=1");
        }
        $index = 1;
        foreach($bill_providers as $bill_provider){
            VendorEBiller::updateOrcreate(['id'=>$index],[
                'biller_name'=>$bill_provider['Name'],
                'biller_id'=>$bill_provider['BillerID']
            ]);
            $index++;
        }
        
        $billers = VendorEBiller::all();
        
        $pages = [];
        $page = '';
        foreach ($billers as $biller) {
            $menu_item = $biller->id . ". " . $biller->biller_name . "|";
            if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                array_push($pages, $page);
                $page = '';
                $page .= $menu_item;
            } else {
                $page .= $menu_item;
            }
        }
        if($page != ''){
            array_push($pages, $page);
        }

        $response = '';
        if(count($pages)==1){
            $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
        }elseif(count($pages)!=1 && $request->page==1){
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
        }elseif(count($pages)==$request->page){
            $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }else{
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }
        $message = __('ussd.billers_list',['billers'=>$response]);
        return response()->json(['session_continue'=>1,'response'=>$message]);
    }

    public function ethSwitchBillLookup(Request $request){
        try{
            $biller = VendorEBiller::where('id',$request->biller_choice)->firstOrFail();
            $bill = $this->amoleService->ethSwitchLookup($biller->biller_id,$request->bill_id);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line1']."|".$bill['Line2']."|".$bill['Line5']."|".$bill['Line8']."|"."1. Coninue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function ethSwitchPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $biller = VendorEBiller::where('id',$request->biller_choice)->firstOrFail();
        $bill_id = $request->bill_id;
        $additional_info=[
            'BODY_AdditionalInfo1'=>Vendor::ETHSWITCH,
            'BODY_AdditionalInfo2'=>$biller->biller_id,
            'BODY_AdditionalInfo3'=>$bill_id, //ethswitch bill-id 
        ];

        try{
            $bill = $this->amoleService->ethSwitchLookup($biller->biller_id,$bill_id);
            $business_name = $bill['Line1'];
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_ethswitch',['bill_id'=>$bill_id,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.ethswitch_success',['bill_id'=>$bill_id,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function weBirrBillLookup(Request $request){
        try{
            $bill = $this->amoleService->weBirrLookup($request->bill_id);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line2']."|".$bill['Line3']."|".$bill['Line5']."|".$bill['Line9']."|"."1. Coninue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function weBirrPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $bill_id = $request->bill_id;
        $additional_info=[
            'BODY_VendorAccount'=>$bill_id, //webirr bill-id/wbccode 
            'BODY_AdditionalInfo1'=>Vendor::WEBIRR,
        ];


        try{
            $bill = $this->amoleService->weBirrLookup($bill_id);
            $merchant = $bill['Line2'];
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_webirr',['bill_id'=>$bill_id,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.webirr_success',['bill_id'=>$bill_id,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function uniCashEnterprises(Request $request){
        $enterprises = $this->amoleService->uniCashEnterprisesLookup()['UniCashEnterprises'];
        logger($enterprises);
        if (count($enterprises) != VendorEnterprise::all()->count()) {
            DB::statement("SET foreign_key_checks=0");
            VendorEnterprise::truncate();
            DB::statement("SET foreign_key_checks=1");
        }
        $index = 1;
        foreach($enterprises as $enterprise){
            VendorEnterprise::updateOrcreate(['id'=>$index],[
                'enterprise_name'=>$enterprise['Name'],
                'enterprise_code'=>$enterprise['EnterpriseCode']
            ]);
            $index++;
        }
        
        $enterps = VendorEnterprise::all();

        $pages = [];
        $page = '';
        foreach ($enterps as $enterp) {
            $menu_item = $enterp->id . ". " . $enterp->enterprise_name . "|";
            if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                array_push($pages, $page);
                $page = '';
                $page .= $menu_item;
            } else {
                $page .= $menu_item;
            }
        }
        if($page != ''){
            array_push($pages, $page);
        }

        $response = '';
        if(count($pages)==1){
            $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
        }elseif(count($pages)!=1 && $request->page==1){
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
        }elseif(count($pages)==$request->page){
            $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }else{
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }
        $message = __('ussd.unicash_enterp_list',['enterprises'=>$response]);
        return response()->json(['session_continue'=>1,'response'=>$message]);
    }

    public function uniCashBillLookup(Request $request){
        try{
            $enterp = VendorEnterprise::where('id',$request->enterprise_choice)->firstOrFail();
            $bill = $this->amoleService->uniCashLookup($enterp->enterprise_code,$request->ref_id);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line1']."|".$bill['Line3']."|".$bill['Line5']."|".$bill['Line7']."|".$bill['Line10']."|"."1. Coninue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function uniCashPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $enterp = VendorEnterprise::where('id',$request->enterprise_choice)->firstOrFail();
        $ref_id = $request->ref_id;
        $additional_info=[
            'BODY_VendorAccount'=>$ref_id, //webirr bill-id/wbccode 
            'BODY_AdditionalInfo1'=>Vendor::UNICASH,
            'BODY_AdditionalInfo2'=>$enterp->enterprise_code
        ];


        try{
            $bill = $this->amoleService->uniCashLookup($enterp->enterprise_code, $ref_id);
            $enterprise = $bill['Line3'];
            $date = $bill['Line7'];
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_unicash',['ref_id'=>$ref_id,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.unicash_success',['ref_id'=>$ref_id,'date'=>$date,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function derashBillers(Request $request){
        $bill_providers = $this->amoleService->derashBillersLookup()['DerashBillers'];
        logger($bill_providers);
        if (count($bill_providers) != VendorDBiller::all()->count()) {
            DB::statement("SET foreign_key_checks=0");
            VendorDBiller::truncate();
            DB::statement("SET foreign_key_checks=1");
        }
        $index = 1;
        foreach($bill_providers as $bill_provider){
            VendorDBiller::updateOrcreate(['id'=>$index],[
                'biller_name'=>$bill_provider['Name'],
                'biller_id'=>$bill_provider['BillerID']
            ]);
            $index++;
        }
        
        $billers = VendorDBiller::all();
        
        $pages = [];
        $page = '';
        foreach ($billers as $biller) {
            $menu_item = $biller->id . ". " . $biller->biller_name . "|";
            if (strlen($page . $menu_item) > env('USSD_CHAR_LENGTH')) {
                array_push($pages, $page);
                $page = '';
                $page .= $menu_item;
            } else {
                $page .= $menu_item;
            }
        }
        if($page != ''){
            array_push($pages, $page);
        }

        $response = '';
        if(count($pages)==1){
            $response = $pages[$request->page-1].env('BACK_DIGIT').". Back";
        }elseif(count($pages)!=1 && $request->page==1){
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('BACK_DIGIT').". Back";
        }elseif(count($pages)==$request->page){
            $response = $pages[$request->page-1].env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }else{
            $response = $pages[$request->page-1].env('NEXT_DIGIT').". Next|".env('PREV_DIGIT').". Prev|".env('BACK_DIGIT').". Back";
        }
        $message = __('ussd.billers_list',['billers'=>$response]);
        return response()->json(['session_continue'=>1,'response'=>$message]);
    }

    public function derashBillLookup(Request $request){
        try{
            $biller = VendorDBiller::where('id',$request->biller_choice)->firstOrFail();
            $bill = $this->amoleService->derashLookup($biller->biller_id,$request->bill_id);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line1']."|".$bill['Line2']."|".$bill['Line5']."|".$bill['Line6']."|".$bill['Line9']."|"."1. Coninue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function derashPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $biller = VendorDBiller::where('id',$request->biller_choice)->firstOrFail();
        $bill_id = $request->bill_id;
        $additional_info=[
            'BODY_VendorAccount'=>$bill_id, //webirr bill-id/wbccode 
            'BODY_AdditionalInfo1'=>Vendor::DERASH,
            'BODY_AdditionalInfo2'=>$biller->biller_id
        ];


        try{
            $bill = $this->amoleService->derashLookup($biller->biller_id,$bill_id);
            $customer_id = $bill['Line2'];
            $date = $bill['Line6'];
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_derash',['bill_id'=>$bill_id,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.derash_success',['bill_id'=>$bill_id,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function guzoGoBillLookup(Request $request){
        try{
            $bill = $this->amoleService->guzoGoLookup($request->pnr);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line1']."|".$bill['Line3']."|".$bill['Line4']."|".$bill['Line6']."|".$bill['Line10']."|"."1. Continue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function guzoGoPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $pnr = $request->pnr;
        $additional_info=[
            'BODY_VendorAccount'=>$pnr, //guzo go PNR reservation code
            'BODY_AdditionalInfo1'=>Vendor::GUZOGO,
        ];


        try{
            $bill = $this->amoleService->guzoGoLookup($pnr);
            $date = $bill['Line5'];
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_guzogo',['pnr'=>$pnr,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.guzogo_success',['pnr'=>$pnr,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function liyuBusBillLookup(Request $request){
        try{
            $bill = $this->amoleService->liyuBusLookup($request->ticket_no);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line1']."|".$bill['Line2']."|".$bill['Line3']."|".$bill['Line4']."|".$bill['Line5']."|".$bill['Line10']."|"."1. Coninue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function liyuBusPayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $ticket_no = $request->ticket_no;
        $additional_info=[
            'BODY_VendorAccount'=>$ticket_no, // Liyu Bus Ticket Number/Referce ID
            'BODY_AdditionalInfo1'=>Vendor::LIYUBUS,
        ];


        try{
            $bill = $this->amoleService->liyuBusLookup($ticket_no);
            $route = $bill['Line2'];
            $date = $bill['Line5'];
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_liyubus',['ticket_no'=>$ticket_no,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.liyubus_success',['ticket_no'=>$ticket_no,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function websprixBillLookup(Request $request){
        $additional_info=[
            'BODY_AdditionalInfo1'=>Vendor::WEBSPRIX,
            'BODY_VendorAccount'=>$request->client_id,//websprix renewal number
        ];
        $bill = $this->amolePay->billLookup($request->msisdn,$additional_info);

        return [$bill];

    }

    public function websprixPayment(Request $request){

        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $client_id = $request->client_id;
        $additional_info=[
            'BODY_AdditionalInfo1'=>Vendor::WEBSPRIX,
	        'BODY_VendorAccount'=>$client_id,//websprix client id
        ];


	    try{
		
                $bill = $this->amolePay->billLookup($request->msisdn,$additional_info);
                $total_payment = number_format($bill->bodyAmount,2);



            }
            catch(\Exception $ex){
                return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
            }

            if(!isset($request->confirm)){//display confirmation message
                $message = __('ussd.confirm_websprix',['client_id'=>$client_id,'amount'=>$total_payment]);
                return response()->json(['session_continue'=>1,'response'=>$message]);
            }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }

	    try{
		    if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($request->msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.websprix_success',['client_id'=>$client_id,'amount'=>$response->bodyAmount,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }

    }

    public function etairFlygateLookup(Request $request){
        try{
            $bill = $this->amoleService->etairFlygateLookup($request->pnr);
            if((int)$bill['TotalAmount'] != 0){
                $response = $bill['Line1']."|".$bill['Line2']."|".$bill['Line3']."|".$bill['Line6']."|"."1. Coninue | 2. Cancel";
                return response()->json(['session_continue' => 1, 'response' => $response]);
            }else{
                return response()->json(['session_continue'=>0,'response'=>$bill['ServiceAgreement'].'|'.__('ussd.thanks')]);
            }
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function etairFlygatePayment(Request $request){
        $msisdn = UssdMenu::formatMSISDN($request->msisdn);
        $pnr = $request->pnr;
        $additional_info=[
            'BODY_VendorAccount'=>$pnr, // Liyu Bus Ticket Number/Referce ID
            'BODY_AdditionalInfo1'=>Vendor::ETAIRFLY,
        ];


        try{
            $bill = $this->amoleService->etairFlygateLookup($pnr);
            $total_payment = $bill['TotalAmount'];

        }
        catch(\Exception $ex){
            return response()->json(['session_continue' => 0, 'response' => $ex->getMessage()]);
        }

        if(!isset($request->confirm)){//display confirmation message
            $message = __('ussd.confirm_etairfly',['pnr'=>$pnr,'amount'=>$total_payment]);
            return response()->json(['session_continue'=>1,'response'=>$message]);
        }

        if($request->confirm!=env('CONFIRM_DIGIT')){
            return  response()->json(['session_continue'=>0,'response'=>__('ussd.thanks')]);
        }


        try{
            if($request->is_agent==1){
                $agent = Agent::where('sim_card_number',UssdMenu::formatMSISDN($msisdn))->firstOrFail();
                $additional_info['BODY_AdditionalInfo5']=$agent->device_id;
                $request->pin=null;
            }
            if(isset($request->source_account)){
                $accounts = Account::join('account_types','accounts.account_type_id','=','account_types.id')->where('customer_id',$request->msisdn)->where('usage_type','O')->get();
                $customer_account = $accounts[((int)$request->source_account)-1];
            }
            $response = $this->amolePay->billPayment($request->is_agent==1?"CASH$request->customer_msisdn":$customer_account->account_number,$total_payment,$request->is_agent==0 ? $request->pin:null,$additional_info);

            $response=__('ussd.etairfly_success',['pnr'=>$pnr,'amount'=>$total_payment,'ref_num'=>$response->hdrReferenceNumber]);
            return  response()->json(['session_continue'=>0,'response'=>$response]);
        }
        catch(Exception $ex){
            return  response()->json(['session_continue'=>0,'response'=>$ex->getMessage()]);
        }
    }

    public function unLockAccount(Request $request){

        $customer_id = $request->msisdn;
        $accounts = Account::where('customer_id',$request->msisdn)->get();
        $account = $accounts[((int)$request->account)-1];
        $pin = $request->pin;
        $response = $this->amoleService->accountUnLock($customer_id,$pin,$account->account_number);

        return response()->json(['session_continue'=>0,'response'=>$response]);
    }

    public function lockAccount(Request $request){

        $customer_id = $request->msisdn;
        $accounts = Account::where('customer_id',$request->msisdn)->get();
        $account = $accounts[((int)$request->account)-1];
        $response = $this->amoleService->accountLock($customer_id,$account->account_number);

        return response()->json(['session_continue'=>0,'response'=>$response]);
    }

    public function otpVerify(Request $request){
        $response = $this->amoleService->otpVerify($request->msisdn,$request->otp);
        return $response;
    }

    public function customerCall(Request $request){

        $action = $request->action ?? 'help';
        $device_id = '';
        if($request->transaction_type=="agentLogin" && $action=='resetpin'){
            $reason = "";
            $agent_info = $this->amoleService->AgentDeviceInfo($request->msisdn);
            $device_id = $agent_info['DeviceID'];
            $agent_flag = true;
        }
        else if($action=='resetpin'){
            $reason = "Customer needs help with USSD PIN";
            $agent_flag = false;
        }
        else{
            $reason="Customer needs help with USSD application";
            $agent_flag = false;
        }
        $response = $this->amoleService->customerCall($request->msisdn,$reason,$device_id,$agent_flag);
        return  response()->json(['session_continue'=>0,'response'=>$response['Message']]);
    }

    public function changePIN(Request $request){
        $response = $this->amoleService->changePIN($request->msisdn,$request->pin,$request->new_pin,$request->cnew_pin);
        return  response()->json(['session_continue'=>0,'response'=>$response['PINStatus']]);
    }

    public function languageSet(Request $request){
        $language=[
            1=>'AM',
            2=>'OR',
            3=>'TG',
            4=>'EN'
        ];
        $new_lang=$language[$request->language];
        $response = $this->amoleService->languageSet($request->msisdn,$new_lang);

        Customer::where('mobile_tel',$request->msisdn)->update(['language'=>strtolower($new_lang)]);
        App::setLocale(strtolower($new_lang));
        return  response()->json(['session_continue'=>0,'response'=>$response['Status']]);
    }

    public function agentDeviceInfo(Request $request){
        $agent =  $this->amoleService->agentDeviceInfo($request->msisdn);
        return $agent;
    }

    public function agentLogin(Request $request){

        $agent = Agent::where('sim_card_number',$request->msisdn)->first();
        if(isset($agent->id)){
            if(Hash::check($request->pin,$agent->agent_pin)){
                return response()->json(['session_continue'=>0,'response'=>__('ussd.login_success'),'goto'=>env('AGENT_MENU')]);
            }
            else{
                return   response()->json(['session_continue'=>0,'response'=>__('ussd.invalid_pin')]);
            }
        }
        else{
            return   response()->json(['session_continue'=>0,'response'=>__('ussd.invalid_agent')]);
        }
    }

    public function sendOTP(Request $request){
         $otp = $this->amoleService->OTPSend($request->msisdn);
         if(isset($otp['OTP'])){
              return   response()->json(['session_continue'=>0,'response'=>__('ussd.otp_success',['otp'=>$otp['OTP']])]);
         }
        return   response()->json(['session_continue'=>0,'response'=>__('ussd.otp_fail')]);
    }

    public function pinSet(Request $request){
        return $this->amoleService->pinSet($request->msisdn,$request->pin);
    }

    public function keshiAPI(Request $request){
        // return "Keshi Loan Services";
        if(!isset($request->keshi_data)){
            $data = [
                "msisdn" => $request->msisdn,
                "sessionId" => $request->trans_id,
                "newRequest" => true
            ];
        }elseif(isset($request->keshi_data)){
            $data = [
                "msisdn" => $request->msisdn,
                "sessionId" => $request->trans_id,
                "input" => $request->keshi_data,
                "newRequest" => false
            ];
        }
        $response = $this->keshiLoanService->postToKeshi($data);
        return response()->json(['session_continue'=>!$response['close'],'response'=>$response['menuText']]);
    }

}