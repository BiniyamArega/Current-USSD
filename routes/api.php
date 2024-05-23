<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/


Route::post("test",function (Request $request){
    return $request->all();
});
Route::post('upload',[\App\Http\Controllers\UssdController::class,'uploadDbFiles'])->name('api.upload');//This is for importing language_menus and ussd_menus

Route::match(['get','post'],'ussd',[\App\Http\Controllers\UssdController::class,'incoming'])->name('api.ussd');

Route::post('getCustomer',[\App\Http\Controllers\AmoleController::class,'getCustomer']);
Route::post('getAccounts',[\App\Http\Controllers\AmoleController::class,'getAccounts']);
Route::post('getSourceAccounts',[\App\Http\Controllers\AmoleController::class,'getSourceAccounts']);
Route::post('getDestinationAccounts',[\App\Http\Controllers\AmoleController::class,'getDestinationAccounts']);
// Route::post('accountBalance',[\App\Http\Controllers\AmoleController::class,'accountBalance']);
Route::post('last5Transastions',[\App\Http\Controllers\AmoleController::class,'last5Transastions']);
Route::match(['get','post'],'walletTransfer',[\App\Http\Controllers\AmoleController::class,'walletTransfer']);
Route::post('payMerchant',[\App\Http\Controllers\AmoleController::class,'payMerchant']);
Route::post('transferFunds',[\App\Http\Controllers\AmoleController::class,'transferFunds']);
Route::post('destinationBanks',[\App\Http\Controllers\AmoleController::class,'destinationBanks']);
Route::post('payBills',[\App\Http\Controllers\AmoleController::class,'payBills']);
Route::post('airtimeTopUp',[\App\Http\Controllers\AmoleController::class,'airtimeTopUp']);
Route::post('airtimeGetPIN',[\App\Http\Controllers\AmoleController::class,'airtimeGetPIN']);
Route::post('contentGetTypes',[\App\Http\Controllers\AmoleController::class,'contentGetTypes']);
Route::post('contentGetCat',[\App\Http\Controllers\AmoleController::class,'contentGetCat']);
Route::post('contentGetItems',[\App\Http\Controllers\AmoleController::class,'contentGetItems']);
Route::post('contentGetItemPrice',[\App\Http\Controllers\AmoleController::class,'contentGetItemPrice']);
Route::post('contentCalc',[\App\Http\Controllers\AmoleController::class,'contentCalc']);
Route::post('ticketPayment',[\App\Http\Controllers\AmoleController::class,'ticketPayment']);
Route::post('lockAccount',[\App\Http\Controllers\AmoleController::class,'lockAccount']);
Route::post('unLockAccount',[\App\Http\Controllers\AmoleController::class,'unLockAccount']);
Route::post('registerExisting',[\App\Http\Controllers\AmoleController::class,'registerExisting']);
Route::post('registerNew',[\App\Http\Controllers\AmoleController::class,'registerNew']);
Route::post('airtimeDenominations',[\App\Http\Controllers\AmoleController::class,'airtimeDenominations']);
Route::post('airtimeProviders',[\App\Http\Controllers\AmoleController::class,'airtimeProviders']);
Route::post('otpVerify',[\App\Http\Controllers\AmoleController::class,'otpVerify']);
Route::post('billServiceProviders',[\App\Http\Controllers\AmoleController::class,'billServiceProviders']);
Route::post('billServiceFee',[\App\Http\Controllers\AmoleController::class,'billServiceFee']);
Route::post('billLookUp',[\App\Http\Controllers\AmoleController::class,'billLookUp']);
Route::post('billPay',[\App\Http\Controllers\AmoleController::class,'billPay']);
Route::post('dstvCatalog',[\App\Http\Controllers\AmoleController::class,'dstvCatalog']);
Route::post('dstvBillLookUp',[\App\Http\Controllers\AmoleController::class,'dstvBillLookUp']);
Route::post('dstvPayment',[\App\Http\Controllers\AmoleController::class,'dstvPayment']);
Route::post('canalBillLookUp',[\App\Http\Controllers\AmoleController::class,'canalBillLookUp']);
Route::post('canalPayment',[\App\Http\Controllers\AmoleController::class,'canalPayment']);
Route::post('etairBillLookUp',[\App\Http\Controllers\AmoleController::class,'etairBillLookUp']);
Route::post('etairPayment',[\App\Http\Controllers\AmoleController::class,'etairPayment']);
Route::post('weBirrBillLookup',[\App\Http\Controllers\AmoleController::class,'weBirrBillLookup']);
Route::post('weBirrPayment',[\App\Http\Controllers\AmoleController::class,'weBirrPayment']);
Route::post('guzoGoBillLookup',[\App\Http\Controllers\AmoleController::class,'guzoGoBillLookup']);
Route::post('guzoGoPayment',[\App\Http\Controllers\AmoleController::class,'guzoGoPayment']);
Route::post('liyuBusBillLookup',[\App\Http\Controllers\AmoleController::class,'liyuBusBillLookup']);
Route::post('liyuBusPayment',[\App\Http\Controllers\AmoleController::class,'liyuBusPayment']);
Route::post('uniCashEnterprises',[\App\Http\Controllers\AmoleController::class,'uniCashEnterprises']);
Route::post('uniCashBillLookup',[\App\Http\Controllers\AmoleController::class,'uniCashBillLookup']);
Route::post('uniCashPayment',[\App\Http\Controllers\AmoleController::class,'uniCashPayment']);
Route::post('derashBillers',[\App\Http\Controllers\AmoleController::class,'derashBillers']);
Route::post('derashBillLookup',[\App\Http\Controllers\AmoleController::class,'derashBillLookup']);
Route::post('derashPayment',[\App\Http\Controllers\AmoleController::class,'derashPayment']);
Route::post('ethSwitchBillers',[\App\Http\Controllers\AmoleController::class,'ethSwitchBillers']);
Route::post('ethSwitchBillLookup',[\App\Http\Controllers\AmoleController::class,'ethSwitchBillLookup']);
Route::post('ethSwitchPayment',[\App\Http\Controllers\AmoleController::class,'ethSwitchPayment']);
Route::post('websprixBillLookUp',[\App\Http\Controllers\AmoleController::class,'websprixBillLookUp']);
Route::post('websprixPayment',[\App\Http\Controllers\AmoleController::class,'websprixPayment']);
Route::post('etairFlygateLookup',[\App\Http\Controllers\AmoleController::class,'etairFlygateLookup']);
Route::post('etairFlygatePayment',[\App\Http\Controllers\AmoleController::class,'etairFlygatePayment']);
Route::post('changePIN',[\App\Http\Controllers\AmoleController::class,'changePIN']);
Route::post('help',[\App\Http\Controllers\AmoleController::class,'customerCall']);
Route::post('languageSet',[\App\Http\Controllers\AmoleController::class,'languageSet']);
Route::post('agentDeviceInfo',[\App\Http\Controllers\AmoleController::class,'agentDeviceInfo']);
Route::post('sendOTP',[\App\Http\Controllers\AmoleController::class,'sendOTP']);
Route::post('makePayment',[\App\Http\Controllers\AmoleController::class,'makePayment']);
Route::post('agentLogin',[\App\Http\Controllers\AmoleController::class,'agentLogin']);
Route::post('pinSet',[\App\Http\Controllers\AmoleController::class,'pinSet']);
Route::post('eWalletProviders',[\App\Http\Controllers\AmoleController::class,'eWalletProviders']);
Route::post('destinationBank',[\App\Http\Controllers\AmoleController::class,'destinationBank']);
Route::post('keshiAPI',[\App\Http\Controllers\AmoleController::class,'keshiAPI']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
