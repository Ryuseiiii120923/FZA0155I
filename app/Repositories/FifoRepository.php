<?php

namespace App\Repositories;

use App\Models\Auth\FifoConfirmation;
use Illuminate\Support\Facades\DB;

class FifoRepository
{
    public function findOldestPendingLot(string $part): ?string
    {
        return DB::connection('sqlsrv') // palitan kung iba ang connection name
            ->table('成形実績 as MD')
            ->leftJoin('計量１ as HF', 'MD.流動NO', '=', 'HF.流動NO')
            ->where('MD.品番', $part)
            ->whereRaw("ISNULL(仕上完品, '') = ''")
            ->whereRaw("ISNULL(完納検査, '') = ''")
            ->orderByRaw('SUBSTRING(成形ﾛｯﾄ, 3, 6)')
            ->value('成形ﾛｯﾄ');
    }

    public function hasConfirmation(int|string $ppf): bool
    {
        return FifoConfirmation::where('PPFNo', $ppf)
            ->where('Process', 'VI')
            ->exists();
    }
}