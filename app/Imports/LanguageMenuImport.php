<?php

namespace App\Imports;

use App\Models\LanguageMenu;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class LanguageMenuImport implements ToModel, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return new LanguageMenu([
            "id" => $row['id'],
            "menu_id" => $row['menu_id'],
            "text" => $row['text'],
            "language_id"=> $row['language_id']
        ]);
    }
}
