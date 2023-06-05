<?php

namespace App\Imports;

use App\Models\UssdMenu;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UssdMenuImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return new UssdMenu([
            "id" => $row['id'],
            "code" => $row['code'],
            "level" =>  $row['level'],
            "text" => $row['text'],
            "action" => $row['action'],
            "param1"=> $row['param1'],
            "param2" => ($row["param2"] != null) ? $row['param2']:"",
            "param3" => ($row["param3"] != null) ? $row['param3']:"",
            "session_continue" =>  $row['session_continue'],
        ]);
    }

}
