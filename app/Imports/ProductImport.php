<?php

namespace App\Imports;

use App\Models\Product;
use Maatwebsite\Excel\Concerns\ToModel;

class ProductImport implements ToModel
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function model(array $row)
    {
        return Product::updateOrCreate([
            "name" => $row[1],
        ],[
            'name' =>  $row[1],
            'type' =>  $row[2],
            'price' =>  $row[5],
            'code' =>  $row[4],
            'cost' =>  $row[6],
            'weight' =>  $row[7],
            'sales_desc' =>  $row[8],
            'image' =>  $row[9],
            'category_id' =>  1,
            'tags' =>  $row[11],
            'tax' =>  $row[12],
        ]);
    }
}
