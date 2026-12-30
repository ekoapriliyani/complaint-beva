<?php

namespace App\Livewire;

use App\Models\Complaint;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
class Dashboard extends Component
{
    public string $preset = 'all';

    public string $complaintType = 'all';

    public ?string $startDate = null;

    public ?string $endDate = null;

    public function mount(): void
    {
        $this->preset = 'all';
        $this->complaintType = 'all';
        $this->startDate = null;
        $this->endDate = null;
    }

    public function applyComplaintType(string $type): void
    {
        $this->complaintType = in_array($type, ['all', 'reguler', 'project'], true) ? $type : 'all';
        $this->dispatchChartUpdate();
    }

    public function applyPreset(string $preset): void
    {
        $this->preset = $preset;

        match ($preset) {
            'today' => [
                $this->startDate = now()->toDateString(),
                $this->endDate = now()->toDateString(),
            ],
            'last_30_days' => [
                $this->startDate = now()->subDays(29)->toDateString(),
                $this->endDate = now()->toDateString(),
            ],
            'this_month' => [
                $this->startDate = now()->startOfMonth()->toDateString(),
                $this->endDate = now()->endOfMonth()->toDateString(),
            ],
            'this_quarter' => [
                $this->startDate = now()->firstOfQuarter()->toDateString(),
                $this->endDate = now()->lastOfQuarter()->toDateString(),
            ],
            'this_year' => [
                $this->startDate = now()->startOfYear()->toDateString(),
                $this->endDate = now()->endOfYear()->toDateString(),
            ],
            default => [
                $this->preset = 'all',
                $this->startDate = null,
                $this->endDate = null,
            ],
        };

        $this->dispatchChartUpdate();
    }

    public function updatedStartDate(): void
    {
        $this->preset = 'custom';
        if ($this->startDate && $this->endDate && $this->startDate > $this->endDate) {
            $this->endDate = $this->startDate;
        }
        $this->dispatchChartUpdate();
    }

    public function updatedEndDate(): void
    {
        $this->preset = 'custom';
        if ($this->startDate && $this->endDate && $this->endDate < $this->startDate) {
            $this->startDate = $this->endDate;
        }
        $this->dispatchChartUpdate();
    }

    public function resetFilters(): void
    {
        $this->complaintType = 'all';
        $this->applyPreset('all');
    }

    protected function dispatchChartUpdate(): void
    {
        $data = $this->buildDashboardData();
        $this->dispatch('dashboard-charts-updated', charts: $data['charts']);
    }

    protected function buildDashboardData(): array
    {
        $user = auth()->user();
        $columns = Schema::getColumnListing('complaints');

        // Deteksi kolom Status Alur Kerja & Keputusan Keluhan
        $workflowColumn = collect([
            'workflow_status',
            'flow_status',
            'status_alur',
            'status',
            'complaint_status',
            'approval_status',
            'state',
        ])->first(fn ($col) => in_array($col, $columns, true));

        $decisionColumn = collect([
            'decision',
            'complaint_decision',
            'keputusan',
            'result',
        ])->first(fn ($col) => in_array($col, $columns, true));

        $closedDateColumn = collect(['closed_at', 'closing_date'])
            ->first(fn ($col) => in_array($col, $columns, true));

        $rejectedDateColumn = collect(['rejected_at'])
            ->first(fn ($col) => in_array($col, $columns, true));

        // Base Query dengan Filter Rentang Tanggal & Tipe Keluhan
        $baseQuery = function () {
            return Complaint::query()
                ->when($this->complaintType !== 'all', fn ($q) => $q->where('complaints.complaint_type', $this->complaintType))
                ->when($this->startDate, fn ($q) => $q->whereDate('complaints.created_at', '>=', $this->startDate))
                ->when($this->endDate, fn ($q) => $q->whereDate('complaints.created_at', '<=', $this->endDate));
        };

        // Filter Ditolak (Rejected)
        $applyRejectedFilter = function ($query) use ($workflowColumn, $decisionColumn, $rejectedDateColumn) {
            $query->where(function ($q) use ($workflowColumn, $decisionColumn, $rejectedDateColumn) {
                if ($workflowColumn) {
                    $q->orWhereIn(DB::raw("LOWER({$workflowColumn})"), ['rejected', 'ditolak']);
                }
                if ($decisionColumn) {
                    $q->orWhereIn(DB::raw("LOWER({$decisionColumn})"), ['rejected', 'ditolak']);
                }
                if ($rejectedDateColumn) {
                    $q->orWhereNotNull($rejectedDateColumn);
                }
                $q->orWhereHas('approvals', fn ($app) => $app->where('status', 'rejected'));
            });
        };

        // Filter Diterima / Selesai (Closed)
        $applyClosedFilter = function ($query) use ($workflowColumn, $decisionColumn, $closedDateColumn, $applyRejectedFilter) {
            $query->whereNot($applyRejectedFilter)
                ->where(function ($q) use ($workflowColumn, $decisionColumn, $closedDateColumn) {
                    if ($workflowColumn) {
                        $q->orWhereIn(DB::raw("LOWER({$workflowColumn})"), ['closed', 'selesai', 'approved']);
                    }
                    if ($decisionColumn) {
                        $q->orWhereIn(DB::raw("LOWER({$decisionColumn})"), ['diterima', 'accepted', 'approved', 'closed']);
                    }
                    if ($closedDateColumn) {
                        $q->orWhereNotNull($closedDateColumn);
                    }
                    if (! $workflowColumn && ! $decisionColumn && ! $closedDateColumn) {
                        $q->orWhereHas('approvals', function ($app) {
                            $app->where('document_type', 'form_closing')->where('status', 'approved');
                        });
                    }
                });
        };

        // 1. KPI Utama
        $totalComplaints = $baseQuery()->count();
        $rejectedCount = $baseQuery()->where($applyRejectedFilter)->count();
        $closedCount = $baseQuery()->where($applyClosedFilter)->count();
        $openCount = max($totalComplaints - $closedCount - $rejectedCount, 0);

        // 2. Total Biaya Klaim / Penyelesaian (Hanya kasus yang tidak ditolak)
        $hasResolutionCost = in_array('resolution_cost', $columns, true);
        $hasPaymentAmount = in_array('payment_amount', $columns, true);

        $costExpr = match (true) {
            $hasResolutionCost && $hasPaymentAmount => DB::raw('COALESCE(resolution_cost, payment_amount, 0)'),
            $hasResolutionCost => DB::raw('COALESCE(resolution_cost, 0)'),
            $hasPaymentAmount => DB::raw('COALESCE(payment_amount, 0)'),
            default => null,
        };

        $filteredCost = $costExpr
            ? (float) $baseQuery()->whereNot($applyRejectedFilter)->sum($costExpr)
            : 0;

        $allTimeCost = $costExpr
            ? (float) Complaint::whereNot($applyRejectedFilter)->sum($costExpr)
            : 0;

        // 3. Statistik Keputusan Penyelesaian (Untuk Donut Chart)
        $hasResolutionType = in_array('resolution_type', $columns, true);
        $resolutionStats = [
            'tidak_ada' => $hasResolutionType ? $baseQuery()->whereNot($applyRejectedFilter)->where('resolution_type', 'tidak_ada')->count() : 0,
            'ganti_produk' => $hasResolutionType ? $baseQuery()->whereNot($applyRejectedFilter)->where('resolution_type', 'ganti_produk')->count() : 0,
            'repair' => $hasResolutionType ? $baseQuery()->whereNot($applyRejectedFilter)->where('resolution_type', 'repair')->count() : 0,
        ];

        // 4. Data Grafik Tren (Otomatis Harian jika <= 45 hari, Bulanan jika > 45 hari)
        $trendLabels = [];
        $trendTotal = [];
        $trendClosed = [];
        $trendRejected = [];

        $startCarbon = $this->startDate ? Carbon::parse($this->startDate)->startOfDay() : now()->subMonths(5)->startOfMonth();
        $endCarbon = $this->endDate ? Carbon::parse($this->endDate)->endOfDay() : now()->endOfMonth();
        $diffDays = $startCarbon->diffInDays($endCarbon);

        $trendBaseQuery = fn () => Complaint::query()
            ->when($this->complaintType !== 'all', fn ($q) => $q->where('complaint_type', $this->complaintType));

        if ($this->startDate && $this->endDate && $diffDays <= 45) {
            foreach (CarbonPeriod::create($startCarbon, '1 day', $endCarbon) as $day) {
                $trendLabels[] = $day->translatedFormat('d M');
                $trendTotal[] = $trendBaseQuery()->whereDate('created_at', $day->toDateString())->count();
                $trendClosed[] = $trendBaseQuery()->where($applyClosedFilter)->whereDate('created_at', $day->toDateString())->count();
                $trendRejected[] = $trendBaseQuery()->where($applyRejectedFilter)->whereDate('created_at', $day->toDateString())->count();
            }
        } else {
            $monthStart = $startCarbon->copy()->startOfMonth();
            $monthEnd = $endCarbon->copy()->startOfMonth();
            foreach (CarbonPeriod::create($monthStart, '1 month', $monthEnd) as $month) {
                $trendLabels[] = $month->translatedFormat('M Y');
                $trendTotal[] = $trendBaseQuery()->whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)->count();
                $trendClosed[] = $trendBaseQuery()->where($applyClosedFilter)->whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)->count();
                $trendRejected[] = $trendBaseQuery()->where($applyRejectedFilter)->whereYear('created_at', $month->year)->whereMonth('created_at', $month->month)->count();
            }
        }

        // 5. Top 6 Kategori Keluhan & Faktor 4M (Terkait dengan filter tanggal & tipe keluhan)
        $topCategories = DB::table('complaint_category_pivot')
            ->join('complaint_categories', 'complaint_category_pivot.complaint_category_id', '=', 'complaint_categories.id')
            ->join('complaints', 'complaint_category_pivot.complaint_id', '=', 'complaints.id')
            ->when($this->complaintType !== 'all', fn ($q) => $q->where('complaints.complaint_type', $this->complaintType))
            ->when($this->startDate, fn ($q) => $q->whereDate('complaints.created_at', '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate('complaints.created_at', '<=', $this->endDate))
            ->select('complaint_categories.name', DB::raw('COUNT(*) as total'))
            ->groupBy('complaint_categories.id', 'complaint_categories.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $topProblemFactors = DB::table('complaint_problem_pivot')
            ->join('problem_factors', 'complaint_problem_pivot.problem_factor_id', '=', 'problem_factors.id')
            ->join('complaints', 'complaint_problem_pivot.complaint_id', '=', 'complaints.id')
            ->when($this->complaintType !== 'all', fn ($q) => $q->where('complaints.complaint_type', $this->complaintType))
            ->when($this->startDate, fn ($q) => $q->whereDate('complaints.created_at', '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate('complaints.created_at', '<=', $this->endDate))
            ->select('problem_factors.name', DB::raw('COUNT(*) as total'))
            ->groupBy('problem_factors.id', 'problem_factors.name')
            ->orderByDesc('total')
            ->limit(6)
            ->get();

        $topDepartments = DB::table('complaints')
            ->join('departments', 'complaints.pic_department_id', '=', 'departments.id')
            ->when($this->complaintType !== 'all', fn ($q) => $q->where('complaints.complaint_type', $this->complaintType))
            ->when($this->startDate, fn ($q) => $q->whereDate('complaints.created_at', '>=', $this->startDate))
            ->when($this->endDate, fn ($q) => $q->whereDate('complaints.created_at', '<=', $this->endDate))
            ->select('departments.name', DB::raw('COUNT(*) as total'))
            ->groupBy('departments.id', 'departments.name')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // 6. Antrean Approval Aktif (Selalu real-time tanpa terpotong filter tanggal agar tidak terlewat)
        $pendingApprovalsQuery = DB::table('complaint_approvals')
            ->join('complaints', 'complaint_approvals.complaint_id', '=', 'complaints.id')
            ->where('complaint_approvals.status', 'pending')
            ->whereNotExists(function ($sub) {
                $sub->select(DB::raw(1))
                    ->from('complaint_approvals as ca_rej')
                    ->whereColumn('ca_rej.complaint_id', 'complaints.id')
                    ->where('ca_rej.status', 'rejected');
            })
            ->select(
                'complaints.id',
                'complaints.complaint_number',
                'complaints.customer_name',
                'complaints.project_name',
                'complaints.created_at',
                'complaint_approvals.document_type',
                'complaint_approvals.role_label'
            );

        if ($workflowColumn) {
            $pendingApprovalsQuery->whereNotIn(DB::raw("LOWER(complaints.{$workflowColumn})"), ['rejected', 'ditolak', 'closed']);
        }
        if ($decisionColumn) {
            $pendingApprovalsQuery->whereNotIn(DB::raw("LOWER(complaints.{$decisionColumn})"), ['rejected', 'ditolak']);
        }

        if ($user->department !== 'admin') {
            $roleKeywords = match ($user->department) {
                'sales' => ['Sales Admin'],
                'qc' => ['Quality Control'],
                'ppic' => ['PPIC'],
                'director_sales' => ['Direktur Sales'],
                'director_operation' => ['Direktur Operation'],
                'finance', 'director_finance' => ['Direktur Keuangan', 'Finance'],
                default => [$user->department],
            };

            $pendingApprovalsQuery->where(function ($q) use ($roleKeywords) {
                foreach ($roleKeywords as $keyword) {
                    $q->orWhere('complaint_approvals.role_label', 'like', "%{$keyword}%");
                }
            });
        }

        $myPendingApprovals = $pendingApprovalsQuery
            ->orderByDesc('complaints.created_at')
            ->limit(6)
            ->get();

        // 7. Tabel Complain Terbaru (Sesuai filter tanggal)
        $recentComplaints = $baseQuery()
            ->with(['items', 'approvals'])
            ->latest()
            ->limit(8)
            ->get()
            ->map(function ($item) use ($workflowColumn, $decisionColumn, $closedDateColumn, $rejectedDateColumn) {
                $rawWorkflow = $workflowColumn ? strtolower((string) $item->{$workflowColumn}) : '';
                $rawDecision = $decisionColumn ? strtolower((string) $item->{$decisionColumn}) : '';

                $isRejected = in_array($rawWorkflow, ['rejected', 'ditolak'], true)
                    || in_array($rawDecision, ['rejected', 'ditolak'], true)
                    || ($rejectedDateColumn && ! empty($item->{$rejectedDateColumn}))
                    || $item->approvals->where('status', 'rejected')->isNotEmpty();

                if ($isRejected) {
                    $item->computed_status = 'rejected';

                    return $item;
                }

                $isClosed = in_array($rawWorkflow, ['closed', 'selesai', 'approved'], true)
                    || in_array($rawDecision, ['diterima', 'accepted', 'approved', 'closed'], true)
                    || ($closedDateColumn && ! empty($item->{$closedDateColumn}))
                    || $item->approvals->where('document_type', 'form_closing')->where('status', 'approved')->isNotEmpty();

                $item->computed_status = $isClosed ? 'closed' : 'open';

                return $item;
            });

        return [
            'totalComplaints' => $totalComplaints,
            'openCount' => $openCount,
            'closedCount' => $closedCount,
            'rejectedCount' => $rejectedCount,
            'filteredCost' => $filteredCost,
            'allTimeCost' => $allTimeCost,
            'myPendingApprovals' => $myPendingApprovals,
            'recentComplaints' => $recentComplaints,
            'charts' => [
                'trend' => [
                    'labels' => $trendLabels,
                    'total' => $trendTotal,
                    'closed' => $trendClosed,
                    'rejected' => $trendRejected,
                ],
                'resolution' => [
                    'labels' => ['Tidak Ada Tindakan', 'Ganti Produk', 'Repair / Perbaikan'],
                    'series' => [
                        $resolutionStats['tidak_ada'],
                        $resolutionStats['ganti_produk'],
                        $resolutionStats['repair'],
                    ],
                ],
                'categories' => [
                    'labels' => $topCategories->pluck('name')->values()->all(),
                    'series' => $topCategories->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ],
                'factors' => [
                    'labels' => $topProblemFactors->pluck('name')->values()->all(),
                    'series' => $topProblemFactors->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ],
                'departments' => [
                    'labels' => $topDepartments->pluck('name')->values()->all(),
                    'series' => $topDepartments->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
                ],
            ],
        ];
    }

    public function render()
    {
        return view('livewire.dashboard', $this->buildDashboardData());
    }
}
