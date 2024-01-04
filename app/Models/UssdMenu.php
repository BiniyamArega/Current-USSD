<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class UssdMenu extends Model
{
	use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'id',
        'code',
        'level',
        'text',
        'action',
        'param1',
        'param2',
        'param3',
        'session_continue',
    ];

    public function gettextAttribute($value)
    {
        if($this->action=='submit'||$this->action=='get_submit'){
            return $value;
        }
        $translated = LanguageMenu::where('menu_id',$this->id)->where('language_id',App::getLocale())->first()->text;
        return $translated??$value;
    }

    public static function prepareUssdResponse($transactionId,$message,$action){
        $response = '<?xml version="1.0" encoding="utf-8"?>
                        <methodResponse>
                            <params>
                                <param>
                                    <value>
                                        <struct>
                                            <member>
                                                <name>TransactionId</name>
                                                <value>
                                                    <string>'.$transactionId.'</string>
                                                </value>
                                            </member>
                                            <member>
                                                <name>TransactionTime</name>
                                                <value>
                                                    <dateTime.iso8601>'.date("Ymd\TH:i:s", time()).'</dateTime.iso8601>
                                                </value>
                                            </member>
                                            <member>
                                                <name>USSDResponseString</name>
                                                <value>
                                                    <string>'.str_replace("|","\n",$message).'</string>
                                                </value>
                                            </member>
                                            <member>
                                                <name>action</name>
                                                <value>
                                                    <string>'.$action.'</string>
                                                </value>
                                            </member>
                                        </struct>
                                    </value>
                                </param>
                            </params>
                        </methodResponse>';
        //logger($response);
        return $response;

    }

    public static function formatMSISDN($msisdn){
        $msisdn = trim($msisdn);
        $msisdn = preg_replace('/^09/','2519',$msisdn);
        $msisdn = preg_replace('/^9/','2519',$msisdn);
        $msisdn = preg_replace('/^\+2519/','2519',$msisdn);
        $msisdn = preg_replace('/^\+/','',$msisdn);


        return $msisdn;
    }

    public static function levelAbove($level,$request_id) {
        if(!strchr($level, ".")) {
            return($level);
        }

        //check if level above is a get_data level
        $level = substr($level, 0, strrpos($level, "."));

        $level_update = UssdRequest::where('id',$request_id)->first();
        $level_update->level=$level;
        $level_update->current_page=1;
        $level_update->save();
        

        logger('Going up one level: '.$level);
        $db_level = UssdMenu::where('level',$level)->first();
        if(isset($db_level->action) && ($db_level->action=='get_data' || $db_level->action=='submit')){
            //we go to the next level above
            $level = UssdMenu::levelAbove($level,$request_id);
        }

        return $level;
    }

    public static function nextPage($request_id){
            $request = UssdRequest::where('id',$request_id)->first();
            $request->current_page=$request->current_page+1;
            $request->save();
            return $request->current_page;
    }

    public static function previousPage($request_id){
        $request = UssdRequest::where('id',$request_id)->first();
        $request->current_page=$request->current_page-1;
        $request->save();
        return $request->current_page;
    }

    public static function goToLevel($request_id,$level): array
    {
        try{
            UssdRequest::where('id',$request_id)->update(['level'=>$level,'current_page'=>1]);
            $menu = UssdMenu::where('level',$level)->firstOrfail();
            return ['type'=>$menu->session_continue==1 ? 'continue' :'end','message'=>$menu->text];
        }
        catch (\Exception $ex){
            return ['type'=>'end','message'=>$ex->getMessage()];
        }
    }

    public static function menuItemExists($code, $level){
        logger("looking for menu: $level");
        $menu =  UssdMenu::where('code',$code)->where('level',$level)->first();

        if(isset($menu)){
            logger("found menu: ".$menu);
            return $menu;
        }
        else{
            logger('Not found menu: '.$level);
            return null;
        }

    }

    public static function handleRequest($message_id){
        $error_msg="";

        $message = DB::table('ussd_messages')
            ->leftJoin('ussd_requests','ussd_messages.request_id','=','ussd_requests.id')
            ->select('message', 'transaction_id', 'msisdn', 'ussd_code', 'level','request_id','current_page')
            ->where('ussd_messages.id',$message_id)
            ->first();
        $current_page = $message->current_page;
        logger("UssdMessage.message: ".$message->message);
        logger("UssdMessage.transactionid: ".$message->transaction_id);
        if(!$message) {
            return(['type' => 'end', 'message' => __("ussd.error")]);
        }

        //Variable collection and setting should happen after menu has been shown
        if(!empty($message->level)) {
            $menu=UssdMenu::where('code','=',$message->ussd_code)
                ->where('level','=',$message->level)
                ->first();

            if($menu->action=='set_data'){
                UssdRequestVariable::where('name',$menu->param1)->where('request_id','=',$message->request_id)->delete();
                $rv = new UssdRequestVariable();
                $rv->request_id=$message->request_id;
                $rv->name=$menu->param1;
                $rv->value=$menu->param2;
                $rv->save();
            }
            if($menu->action=='get_data' || $menu->action=='get_set'|| $menu->action=='get_submit'){
                UssdRequestVariable::where('name',$menu->param1)->where('request_id','=',$message->request_id)->delete();
                $rv = new UssdRequestVariable();
                $rv->request_id=$message->request_id;
                $rv->name=$menu->param1;
                $rv->value=$message->message;
                $rv->save();
            }
        }

        $level="1";
        //Find out what to show next, but only if we are continuing
        if(empty($message->level)) { // First request
            $level="1";
        //TODO Include logic for shortcuts entered on input menu - possibly by an iterative follow through of the digit sections
        } else {
            if($menu->session_continue==1) {
                //Try to match digit entered
                if(UssdMenu::menuItemExists($message->ussd_code, $message->level.".".$message->message)) {
                    $level=$message->level.".".$message->message;
                    //Match default menu if any
                }
                elseif($message->level=='1.7.3.X'){
                    $level=$message->level;
                }
                elseif($message->message === '00') { //Go up one level on entry of zero
                    $current_page = UssdMenu::nextPage($message->request_id);
                    $level=$message->level;
                }
                elseif($message->message === '000') { //Go up one level on entry of zero
                    $current_page = UssdMenu::previousPage($message->request_id);
                    $level=$message->level;
                }
                elseif($message->message === '0') { //Go up one level on entry of zero
                    $menu->action='';
                    $level=UssdMenu::levelAbove($message->level,$message->request_id);
                }
                elseif(UssdMenu::menuItemExists($message->ussd_code, $message->level.".X")) {
                    $level=$message->level.".X";
                }
                else {
                    logger($message->level);
                    $level=$message->level;
                    $error_msg="Invalid input '".$message->message."'\n";
                }
            }
        }
        UssdRequest::where('id',$message->request_id)->update(['level'=>$level]);
        $menu=UssdMenu::where('code','=',$message->ussd_code)
            ->where('level','=',$level)
            ->first();
        UssdMessage::where('id',$message_id)->update(['processed_in'=>1,'processed_out'=>1,'response'=>$error_msg.$menu->text]);

        if(!$menu) {
            return(array('type' => 'end', 'message' => __("ussd.error")));
        }
        if($menu->action=='goto') {
            $level=$menu->param1;
            $menu=UssdMenu::where('code','=',$message->ussd_code)
                ->where('level','=',$level)
                ->first();
            UssdRequest::where('id',$message->request_id)->update(['level'=>$level]);
            UssdMessage::where('id',$message_id)->update(['processed_in' => 1, 'processed_out' => 1, 'response' =>  $error_msg.$menu->text]);

        }
        if($menu->action=='reset') {
            UssdRequestVariable::where('request_id',$message->request_id)->delete();
        }

        if($menu->action=='submit') {
            if($message->message === '0') { //Go up one level on entry of zero
                $menu->action='';
                $level=UssdMenu::levelAbove($message->level,$message->request_id);
                UssdRequest::where('id',$message->request_id)->update(['level'=>$level]);
                $menu=UssdMenu::where('code','=',$message->ussd_code)
                    ->where('level','=',$level)
                    ->first();
            }
            else{
                $data=array('code' => $message->ussd_code, 'msisdn' => $message->msisdn,'page'=>$current_page);
                $request_vars=UssdRequestVariable::where('request_id',$message->request_id)->get();
                foreach($request_vars as $request_var) {
                    $data[$request_var->name]=$request_var->value;
                }

                try {
                    logger(env('USSD_API_URL').$menu->param1);
                    logger($data);
                    $client = new \GuzzleHttp\Client();
                    $response = $client->request("POST", env('USSD_API_URL').$menu->param1, ["form_params" => $data]);
                    $fields = json_decode($response->getBody(), true);
                    if(isset($fields['goto'])){
                        return self::goToLevel($message->request_id,$fields['goto']);
                    }

                    $menu->text = str_replace("XXRESPONSEXX", $fields['response'], $menu->text);
                    $menu->session_continue = $fields['session_continue'];

                }
                catch (\Exception $e){
                    logger($e->getTraceAsString());
                    return ['type'=>'end','message'=>__('ussd.error')];
                }
            }
        }

        if($menu->action=='get_submit') {//get data and submit
            if($message->message === '0') { //Go up one level on entry of zero
                $menu->action='';
                $level=UssdMenu::levelAbove($message->level,$message->request_id);
                UssdRequest::where('id',$message->request_id)->update(['level'=>$level]);
                $menu=UssdMenu::where('code','=',$message->ussd_code)
                    ->where('level','=',$level)
                    ->first();
            }
            else{
                UssdRequestVariable::where('name',$menu->param1)->where('request_id',$message->request_id)->delete();
                $rv= new UssdRequestVariable();
                $rv->request_id=$message->request_id;
                $rv->name=$menu->param1;
                $rv->value=$message->message;
                $rv->save();

                $data=array('code' => $message->ussd_code, 'msisdn' => $message->msisdn,'page'=>$current_page,'trans_id'=>$message->transaction_id);
                $request_vars=UssdRequestVariable::where('request_id',$message->request_id)->get();

                foreach($request_vars as $request_var) {
                    $data[$request_var->name]=$request_var->value;
                }
                try {
                    logger(env('USSD_API_URL').$menu->param2);
                    logger($data);
                    $client = new \GuzzleHttp\Client();
                    $response = $client->request("POST", env('USSD_API_URL').$menu->param2, ["form_params" => $data]);
                    $fields = json_decode($response->getBody(), TRUE);
                    if(isset($fields['goto'])){
                        return self::goToLevel($message->request_id,$fields['goto']);
                    }

                    $menu->text = str_replace("XXRESPONSEXX", $fields['response'], $menu['text']);
                    $menu->session_continue = $fields['session_continue'];
                    if(isset($fields['goto'])){
                        return self::goToLevel($message->request_id,$fields['goto']);
                    }
                }
                catch (\Exception $e){
                    logger($e->getTraceAsString());
                    return ['type'=>'end','message'=>__('ussd.error')];
                }
            }
        }

        if($menu->action=='get_set') {//get data and set
            if($message->message== '0') { //Go up one level on entry of zero
                $menuaction='';
                $level=UssdMenu::levelAbove($message->level,$message->request_id);

                UssdRequest::where('id',$message->request_id)->update(['level'=>$level]);
                $menu=UssdMenu::where('code','=',$message->ussd_code)
                    ->where('level','=',$level)
                    ->first();
            }
            else{
                UssdRequestVariable::where('name',$menu->param1)->where('request_id',$message->request_id)->delete();
                $rv = new UssdRequestVariable();
                $rv->name=$menu->param1;
                $rv->value=$menu->param3;
                $rv->request_id=$message->request_id;
                $rv->save();

                UssdRequestVariable::where('name',$menu->param1)->where('request_id',$message->request_id)->delete();
                $rv = new UssdRequestVariable();
                $rv->name=$menu->param1;
                $rv->value=$message->message;
                $rv->request_id=$message->request_id;
                $rv->save();
            }
        }

        if($menu->action=='set_submit') {//get data and submit
            if($message->message === '0') { //Go up one level on entry of zero
                $menu->action='';
                $level=UssdMenu::levelAbove($message->level,$message->request_id);
                UssdRequest::where('id',$message->request_id)->update(['level'=>$level]);
                $menu=UssdMenu::where('code','=',$message->ussd_code)
                    ->where('level','=',$level)
                    ->first();
            }
            else{
                UssdRequestVariable::where('name',$menu->param1)->where('request_id',$message->request_id)->delete();
                $rv = new UssdRequestVariable();
                $rv->name=$menu->param1;
                $rv->value=$menu->param2;
                $rv->request_id=$message->request_id;
                $rv->save();

                $data=array('code' => $message->ussd_code, 'msisdn' => $message->msisdn,'page'=>$current_page);

                $request_vars=UssdRequestVariable::where('request_id',$message->request_id)->get();

                foreach($request_vars as $request_var) {
                    $data[$request_var->name]=$request_var->value;
                }
                try{
                    logger(env('USSD_API_URL').$menu->param3);
                    logger($data);
                    $client = new \GuzzleHttp\Client();
                    $response = $client->request("POST",env('USSD_API_URL').$menu->param3, ["form_params"=>$data]);
                    $fields=json_decode($response->getBody(), TRUE);
                    if(isset($fields['goto'])){
                        return self::goToLevel($message->request_id,$fields['goto']);
                    }

                    $menu->text=str_replace("XXRESPONSEXX", $fields['response'], $menu->text);
                    $menu->session_continue = $fields['session_continue'];
                }
                catch (\Exception $e){
                    logger($e->getTraceAsString());
                    return ['type'=>'end','message'=>__('ussd.error')];
                }
            }
        }

        if(strlen($error_msg)>0 || $menu->action=='last') {
            return(array('type' => "end", 'message' => __("ussd.thanks")));
        }

        return(array('type' => $menu->session_continue == 1 ? "continue" : "end", 'message' => $error_msg.$menu->text));
    }
}
