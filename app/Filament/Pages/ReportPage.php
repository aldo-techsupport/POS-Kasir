<?php

namespace App\Filament\Pages;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\Sale;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

class ReportPage extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartBar;

    protected string $view = 'filament.pages.report-page';

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan';

    protected static ?int $navigationSort = 8;

    #[Url]
    public ?string $dateFrom = null;

    #[Url]
    public ?string $dateTo = null;

    #[Url]
    public ?string $branchFilter = null;

    public function mount(): void
    {
        // Default: bulan ini
        $this->dateFrom = $this->dateFrom ?? now()->startOfMonth()->format('Y-m-d');
        $this->dateTo   = $this->dateTo   ?? now()->endOfMonth()->format('Y-m-d');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === 'ADMIN';
    }

    public function applyFilter(): void
    {
        // Livewire reactive — properti sudah ter-bind, tinggal re-render
    }

    public function resetFilter(): void
    {
        $this->dateFrom     = now()->startOfMonth()->format('Y-m-d');
        $this->dateTo       = now()->endOfMonth()->format('Y-m-d');
        $this->branchFilter = null;
    }

    public function getViewData(): array
    {
        $user    = auth()->user();
        $storeId = $user->store_id;

        $from = $this->dateFrom ? \Carbon\Carbon::parse($this->dateFrom)->startOfDay() : null;
        $to   = $this->dateTo   ? \Carbon\Carbon::parse($this->dateTo)->endOfDay()     : null;

        $branches = Branch::where('store_id', $storeId)->orderBy('created_at')->get();

        // Base query dengan filter tanggal & cabang
        $saleQuery = Sale::whereHas('branch', fn($q) => $q->where('store_id', $storeId));
        if ($from) $saleQuery->where('created_at', '>=', $from);
        if ($to)   $saleQuery->where('created_at', '<=', $to);
        if ($this->branchFilter) $saleQuery->where('branch_id', $this->branchFilter);

        $expenseQuery = Expense::whereHas('branch', fn($q) => $q->where('store_id', $storeId));
        if ($from) $expenseQuery->where('created_at', '>=', $from);
        if ($to)   $expenseQuery->where('created_at', '<=', $to);
        if ($this->branchFilter) $expenseQuery->where('branch_id', $this->branchFilter);

        $salesByBranch = (clone $saleQuery)
            ->selectRaw('branch_id, SUM(total) as total_sum, COUNT(*) as count')
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        $expensesByBranch = (clone $expenseQuery)
            ->selectRaw('branch_id, SUM(amount) as amount_sum')
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');

        $totals = (clone $saleQuery)
            ->selectRaw('SUM(total) as total_sum, COUNT(*) as count')
            ->first();

        $expenseTotal = (clone $expenseQuery)->sum('amount');
        $revenueTotal = (int) ($totals->total_sum ?? 0);
        $profit       = $revenueTotal - (int) $expenseTotal;

        $recent = (clone $saleQuery)
            ->with(['branch', 'cashier'])
            ->orderByDesc('created_at')
            ->take(20)
            ->get();

        return compact(
            'branches', 'salesByBranch', 'expensesByBranch',
            'totals', 'expenseTotal', 'revenueTotal', 'profit', 'recent'
        );
    }
}
