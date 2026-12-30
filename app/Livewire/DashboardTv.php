<?php

namespace App\Livewire;

use App\Models\Complaint;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;

#[Layout('layouts.tv')]
#[Title('Dashboard Mode TV - PT Bevananda Mustika')]
class DashboardTv extends Dashboard
{
    public string $lastUpdated = '';

    public string $selectedYear = 'all';

    public string $selectedMonth = 'all';

    public function mount(): void
    {
        parent::mount();
        $this->selectedYear = 'all';
        $this->selectedMonth = 'all';
        $this->lastUpdated = now()->format('H:i:s');
    }

    public function updatedSelectedYear(): void
    {
        if ($this->selectedYear === 'all') {
            $this->selectedMonth = 'all';
        }

        $this->syncPeriodDates();
    }

    public function updatedSelectedMonth(): void
    {
        if ($this->selectedMonth !== 'all' && $this->selectedYear === 'all') {
            $this->selectedYear = (string) now()->year;
        }

        $this->syncPeriodDates();
    }

    protected function syncPeriodDates(): void
    {
        if ($this->selectedYear === 'all') {
            $this->preset = 'all';
            $this->startDate = null;
            $this->endDate = null;
        } elseif ($this->selectedMonth === 'all') {
            $year = (int) $this->selectedYear;
            $this->preset = 'custom';
            $this->startDate = Carbon::create($year, 1, 1)->toDateString();
            $this->endDate = Carbon::create($year, 12, 31)->toDateString();
        } else {
            $year = (int) $this->selectedYear;
            $month = (int) $this->selectedMonth;
            $date = Carbon::create($year, $month, 1);
            $this->preset = 'custom';
            $this->startDate = $date->copy()->startOfMonth()->toDateString();
            $this->endDate = $date->copy()->endOfMonth()->toDateString();
        }

        $this->lastUpdated = now()->format('H:i:s');
        $this->dispatchChartUpdate();
    }

    public function refreshTvData(): void
    {
        $this->lastUpdated = now()->format('H:i:s');
        $this->dispatchChartUpdate();
    }

    /**
     * @return list<int>
     */
    protected function availableYears(): array
    {
        $currentYear = now()->year;
        $minDate = Complaint::min('created_at');
        $minYear = $minDate ? min(Carbon::parse($minDate)->year, $currentYear - 2) : $currentYear - 2;

        return range($currentYear, $minYear);
    }

    public function render()
    {
        $this->lastUpdated = now()->format('H:i:s');

        return view('livewire.dashboard-tv', array_merge(
            $this->buildDashboardData(),
            ['availableYears' => $this->availableYears()],
        ));
    }
}
