<?php

namespace App\Imports;

use Maatwebsite\Excel\Concerns\ToArray;

class MasterDataImport implements ToArray
{
    /**
     * Mengembalikan array mentah untuk setiap sheet di dalam workbook.
     */
    public function array(array $array): array
    {
        return $array;
    }
}