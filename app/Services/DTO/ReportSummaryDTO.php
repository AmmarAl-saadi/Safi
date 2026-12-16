<?php

namespace App\Services\DTO;

class ReportSummaryDTO
{
    public function __construct(
        public string $type, // 'daily', 'monthly', 'yearly'
        public string $periodTitle,
        public string $startDate,
        public string $endDate,
        public float $totalPurchasesPaid,
        public float $totalSalesReceived,
        public float $grossProfit,
        public float $totalExpenses,
        public float $otherIncome,
        public float $netProfit,
        public int $inStockCount,
        public float $inStockTotalCost,
        public float $pendingPurchasesTotal,
        public float $pendingSalesTotal,
        public array $salesDetails = [],
        public array $purchasesDetails = [],
        public array $expensesDetails = [],
        public array $incomesDetails = [],
        public array $employeesDetails = [],
        public array $periodBreakdown = [],
        public array $chartData = [],
        public float $treasuryCashIn = 0.0,
        public float $treasuryChequesIn = 0.0,
        public float $treasuryCashOut = 0.0,
        public float $treasuryChequesOut = 0.0,
        public float $currentTreasuryBalance = 0.0
    ) {}

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'periodTitle' => $this->periodTitle,
            'startDate' => $this->startDate,
            'endDate' => $this->endDate,
            'totalPurchasesPaid' => $this->totalPurchasesPaid,
            'totalSalesReceived' => $this->totalSalesReceived,
            'grossProfit' => $this->grossProfit,
            'totalExpenses' => $this->totalExpenses,
            'otherIncome' => $this->otherIncome,
            'netProfit' => $this->netProfit,
            'inStockCount' => $this->inStockCount,
            'inStockTotalCost' => $this->inStockTotalCost,
            'pendingPurchasesTotal' => $this->pendingPurchasesTotal,
            'pendingSalesTotal' => $this->pendingSalesTotal,
            'salesDetails' => $this->salesDetails,
            'purchasesDetails' => $this->purchasesDetails,
            'expensesDetails' => $this->expensesDetails,
            'incomesDetails' => $this->incomesDetails,
            'employeesDetails' => $this->employeesDetails,
            'periodBreakdown' => $this->periodBreakdown,
            'chartData' => $this->chartData,
            'treasuryCashIn' => $this->treasuryCashIn,
            'treasuryChequesIn' => $this->treasuryChequesIn,
            'treasuryCashOut' => $this->treasuryCashOut,
            'treasuryChequesOut' => $this->treasuryChequesOut,
            'currentTreasuryBalance' => $this->currentTreasuryBalance,
        ];
    }
}
