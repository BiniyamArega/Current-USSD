<?php

namespace Robin001\LaravelAmole\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    protected $fillable = ['account_type_id','customer_id','account_number','account_open_date','available_balance','status'];

    public function account_type(){
        return $this->belongsTo(AccountType::class,'account_type_id');
    }

    public static function getByCustomerId($customer_id){
        return Account::with('account_type')->where('customer_id',$customer_id)->get();
    }

    public static function updateAccountChanges($customer_id,$accounts){
        foreach($accounts as $account){
            $account_type = AccountType::where('product_type',$account->productType)->first();
            // logger($account_type);
            if(isset($account_type->id)){
                $cust_account = Account::where(['customer_id'=>$customer_id,'account_type_id'=>$account_type->id])->update([
                    'customer_id' => $customer_id,
                    'account_number' => $account->accountNumber,
                    'status' => $account->status,
                    'account_open_date' => $account->accountOpenDate
                ]);
            }
        }
    }

    public static function updateCustomerAccounts($customer_id,$accounts,$db_accounts){
        $accs=[];
        //fillup db accounts
        if(count($accounts) < count($db_accounts)){
            Account::where('customer_id',$customer_id)->delete();
        }
        foreach ($accounts as $account){
            $account_type = AccountType::where('product_type',$account->productType)->first();
            if(!isset($account_type->id)){
                $next_id=AccountType::max('id')+1;
                $account_type = AccountType::create([
                    'id'=>AccountType::max('id')+1,
                    'account_name'=>$account->accountName,
                    'short_name'=>$account->shortName,
                    'product_type'=>$account->productType,
                    'transfer_out'=> $account->transferOut=="Y",
                    'usage_type'=>$account->usageType
                ]);
                $account_type->id=$next_id;
                $account_type->save();
                Account::insert([
                    'account_type_id' => $next_id,
                    'customer_id' => $customer_id,
                    'account_number' => $account->accountNumber,
                    'status' => $account->status,
                    'account_open_date' => $account->accountOpenDate
                ]);
            }else{
                $account_found = 0;
                foreach ($db_accounts as $db_account){
                    if($db_account->account_type_id == $account_type->id){
                        $account_found = 1;
                        break;
                    }else{
                        continue;
                    }
                }
                if($account_found == 0){
                    Account::insert([
                        'account_type_id' =>$account_type->id,
                        'customer_id' => $customer_id,
                        'account_number' => $account->accountNumber,
                        'status' => $account->status,
                        'account_open_date' => $account->accountOpenDate
                    ]);
                }
            }
            // $accs[] = [
            //     'account_type_id' => $account_type->id,
            //     'customer_id' => $customer_id,
            //     'account_number' => $account->accountNumber,
            //     'status' => $account->status,
            //     'account_open_date' => $account->accountOpenDate
            // ];
        }

        // $new_accounts = self::array_diff_multi($accs,$db_accounts->toArray());
        // Account::insert($new_accounts);
        // return $new_accounts;

    }

    // public static function  array_diff_multi($arr1,$arr2): array
    // {
    //     $jarr1=[];
    //     $jarr2=[];
    //     foreach($arr1 as $item){
    //         arsort($item);
    //         $jarr1[]= json_encode($item);
    //     }
    //     foreach($arr2 as $item){
    //         arsort($item);
    //         $jarr2[]= json_encode($item);
    //     }

    //     $jdiff=array_diff($jarr1,$jarr2);
    //     $diff=[];
    //     foreach ($jdiff as $jd){
    //         $diff[]=json_decode($jd,true);
    //     }
    //     return $diff;
    // }
}
