<?php

//const LOG_FILE = '/var/log/ussd/incoming.log';
const LOG_FILE = './incoming.log';
const USSD_URL = 'http://localhost:8080/fettanussd/public/api/ussd';

$ip = $_SERVER['REMOTE_ADDR'];
$userAgent = $_SERVER['HTTP_USER_AGENT'];
$request = file_get_contents("php://input");

logger1($ip,$userAgent,$request);
logger1($ip,$userAgent,print_r($_REQUEST,true));
$response = handleUssdRequest($request);
logger1($ip,$userAgent,$response);
header("Content-Type: text/xml");
echo $response;


function logger1($ip,$userAgent,$message){
    $log_message = $ip."-- ".date('Y-m-d H:i:s.u')."--".$userAgent.":: ".$message;
    $contents = file_get_contents(LOG_FILE);
    file_put_contents(LOG_FILE,$contents."\n".$log_message);
}

function handleUssdRequest($request){
    $curl = curl_init();

    curl_setopt_array($curl, array(
        CURLOPT_URL => USSD_URL,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS => $request,
        CURLOPT_HTTPHEADER => array(
            'Content-Type: text/xml'
        ),
    ));

    $response = curl_exec($curl);

    curl_close($curl);
    return $response;

}
