<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Log;
use Robin001\LaravelAmole\Models\Customer;

class AssignTrxId
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {


        $msisdn = $request->msisdn ?? null;
        $trxId = $request->trxId ?? null;

        if(!isset($msisdn)){
            $content = trim($request->getContent());
            $data= xmlrpc_decode($request->getContent());
            $trxId = $data[0]['TransactionId'] ?? null;
            $msisdn = $data[0]['MSISDN'] ?? null;
        }

        Log::withContext([$trxId.$msisdn]);

        $customer = Customer::where('mobile_tel',$msisdn)->first();
        if(isset($customer->id)){
            App::setLocale(strtolower($customer->language));
        }
        return $next($request);
    }
}
