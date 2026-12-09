<?php

namespace App\Exports;

use App\Models\ChassisOrder;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class ChassisOrdersTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function array(): array
    {
        $nextOrder = ChassisOrder::generateOrderNumber();
        $nextNumOnly = ltrim($nextOrder, 'Nn');
        $today = now()->format('d/m/Y');

        return [
            [$today, $nextNumOnly, 'EXEMPLE CLIENT', 'BK123456', 'LB405PMG5TC136355', 'RIBEIRO BECANE', 'NOIR BRILLANT', 13000],
            [$today, '', 'EXEMPLE CLIENT 2', 'RC:18245', 'LATXCBLY2T1814281', 'DOCKER C50 FD', 'BLEU BAT', 10800],
        ];
    }

    public function headings(): array
    {
        return [
            'DATE',
            'N° FACT',
            'Nom du client',
            'N° CIN',
            'N° CHÂSSIS',
            'FAMILLE',
            'COULEUR',
            'PRIX',
        ];
    }
}
