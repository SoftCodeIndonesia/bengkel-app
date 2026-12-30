<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class Report implements WithMultipleSheets
{
    protected $cashInRows;
    protected $cashOutRows;
    protected $receivables;
    protected $payables;
    protected $sublets;

    public function __construct($cashInRows, $cashOutRows, $receivables, $payables, $sublets)
    {
        $this->cashInRows = $cashInRows;
        $this->cashOutRows = $cashOutRows;
        $this->receivables = $receivables;
        $this->payables = $payables;
        $this->sublets = $sublets;
    }

    public function sheets(): array
    {
        return [
            'Cash IN' => new CashInSheet($this->cashInRows),
            'Cash OUT' => new CashOutSheet($this->cashOutRows),
            'Piutang & Utang' => new ReceivablePayableSheet($this->receivables, $this->payables),
            'Keuntungan Sublet' => new SubletProfitSheet($this->sublets),
        ];
    }
}
