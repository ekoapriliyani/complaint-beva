<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintApproval;
use App\Models\ComplaintCategory;
use App\Models\Department;
use App\Models\ProblemFactor;
use App\Services\NotificationDispatcher;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class ComplaintController extends Controller
{
    public function index(Request $request)
    {
        $perPage = (int) $request->input('per_page', 10);
        if (! in_array($perPage, [10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $query = Complaint::with(['items', 'categories', 'problemFactors'])
            ->latest('complaint_date')
            ->latest('id');

        // 1. Pencarian Bebas (No. Dokumen, Customer, Project, PO, atau Nama Produk)
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('complaint_number', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhereHas('items', function ($itemQuery) use ($search) {
                        $itemQuery->where('product_type', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Filter Status Alur Kerja
        if ($request->filled('status')) {
            $query->where('workflow_status', $request->input('status'));
        }

        // 3. Filter Keputusan Keluhan
        if ($request->filled('decision')) {
            $query->where('decision_status', $request->input('decision'));
        }

        // 4. Filter Kategori Keluhan
        if ($request->filled('category')) {
            $query->whereHas('categories', function ($catQuery) use ($request) {
                $catQuery->where('complaint_categories.id', $request->input('category'));
            });
        }

        // 5. Filter Rentang Tanggal Complain
        if ($request->filled('start_date')) {
            $query->whereDate('complaint_date', '>=', $request->input('start_date'));
        }
        if ($request->filled('end_date')) {
            $query->whereDate('complaint_date', '<=', $request->input('end_date'));
        }

        // Pagination dengan mempertahankan seluruh parameter filter & search di URL
        $complaints = $query->paginate($perPage)->withQueryString();
        $categories = ComplaintCategory::orderBy('name')->get();

        return view('complaints.index', compact('complaints', 'categories', 'perPage'));
    }

    public function create(Request $request)
    {
        abort_unless(auth()->user()->canAccess('complaints.create'), 403, 'Anda tidak memiliki hak akses untuk membuat keluhan baru.');

        $nextNumber = Complaint::generateNumber();

        return view('complaints.create', compact('nextNumber'));
    }

    // TAHAP 1: SALES ADMIN (Bagian A)
    public function store(Request $request)
    {
        abort_unless(auth()->user()->canAccess('complaints.create'), 403, 'Anda tidak memiliki hak akses untuk membuat keluhan baru.');

        $validated = $request->validate([
            'complaint_type' => 'required|in:reguler,project',
            'complaint_date' => 'required|date',
            'customer_name' => 'required|string|max:255',
            'project_name' => 'nullable|string|max:255',
            'po_number' => 'nullable|string|max:100',
            'so_number' => 'nullable|string|max:100',
            'customer_complaints' => 'required|array|min:1',
            'customer_complaints.*.title' => 'required|string|max:255',
            'customer_complaints.*.description' => 'nullable|string',
            'customer_complaints.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'customer_request' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_type' => 'required|string|max:255',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string|max:50',
            'evidences.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        $complaint = DB::transaction(function () use ($validated, $request): Complaint {
            $complaint = Complaint::create([
                'complaint_number' => Complaint::generateNumber(),
                'complaint_type' => $validated['complaint_type'],
                'complaint_date' => $validated['complaint_date'],
                'customer_name' => $validated['customer_name'],
                'project_name' => $validated['project_name'] ?? null,
                'po_number' => $validated['po_number'] ?? null,
                'so_number' => $validated['so_number'] ?? null,
                'customer_complaint_desc' => '-',
                'customer_request' => $validated['customer_request'] ?? null,
                'workflow_status' => 'waiting_qc_ppic',
                'created_by' => $request->user()->id,
            ]);

            $summary = $this->syncCustomerComplaints($request, $complaint, $validated['customer_complaints']);
            $complaint->update(['customer_complaint_desc' => $summary]);

            foreach ($validated['items'] as $item) {
                $complaint->items()->create([
                    'product_type' => $item['product_type'],
                    'qty' => $item['qty'],
                    'unit' => $item['unit'],
                ]);
            }

            if ($request->hasFile('evidences')) {
                foreach ($request->file('evidences') as $file) {
                    $path = $file->store('complaints/customer', 'public');
                    $complaint->attachments()->create([
                        'stage' => 'customer_evidence',
                        'file_path' => $path,
                        'uploaded_by' => $request->user()->id,
                    ]);
                }
            }

            return $complaint;
        });

        app(NotificationDispatcher::class)->notifyComplaintCreated($complaint);

        return redirect()->route('complaints.index')->with('success', 'Tiket keluhan berhasil dibuat dan diteruskan ke QC & PPIC.');
    }

    public function show(Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.view'), 403, 'Anda tidak memiliki hak akses untuk melihat detail keluhan.');

        $complaint->load([
            'items',
            'categories',
            'problemFactors',
            'attachments',
            'labTests',
            'approvals.user',
            'creator',
            'investigator',
            'financeChecker',
            'picDepartment',
            'rootCauseFacts',
            'customerComplaints',
        ]);

        $categories = ComplaintCategory::where('is_active', true)->get();
        $problemFactors = ProblemFactor::where('is_active', true)->get();
        $departments = Department::where('is_active', true)->orderBy('name')->get();

        return view('complaints.show', compact('complaint', 'categories', 'problemFactors', 'departments'));
    }

    // TAHAP 2: QUALITY CONTROL & PPIC (Bagian B - E + Keputusan Terima/Tolak)
    public function investigate(Request $request, Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.revise_qc'), 403, 'Anda tidak memiliki hak akses untuk melakukan investigasi QC/PPIC.');
        abort_unless($complaint->workflow_status === 'waiting_qc_ppic', 422, 'Status dokumen tidak valid untuk tahap investigasi.');

        $validated = $request->validate([
            'pic_department_id' => 'required|exists:departments,id',
            'decision_status' => 'required|in:diterima,ditolak',
            'rejection_reason' => 'required_if:decision_status,ditolak|nullable|string',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'exists:complaint_categories,id',
            'problem_ids' => 'required|array|min:1',
            'problem_ids.*' => 'exists:problem_factors,id',
            'root_cause_facts' => 'required_if:decision_status,diterima|nullable|array|min:1',
            'root_cause_facts.*.title' => 'required_if:decision_status,diterima|nullable|string|max:255',
            'root_cause_facts.*.description' => 'nullable|string',
            'root_cause_facts.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'conclusion' => 'required_if:decision_status,diterima|nullable|string',
            'action_plan' => 'required_if:decision_status,diterima|nullable|string',
            'improvement_plan' => 'required_if:decision_status,diterima|nullable|string',
            'qc_evidences.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $userId = $request->user()->id;

            // Sync Kategori Keluhan & Faktor 4M
            $catPivot = collect($validated['category_ids'])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $userId]]);
            $probPivot = collect($validated['problem_ids'])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $userId]]);
            $complaint->categories()->sync($catPivot);
            $complaint->problemFactors()->sync($probPivot);

            $isRejected = $validated['decision_status'] === 'ditolak';

            $rootCauseSummary = $isRejected
                ? null
                : $this->syncRootCauseFacts($request, $complaint, $validated['root_cause_facts'] ?? []);

            if ($isRejected) {
                $this->clearRootCauseFacts($complaint);
            }

            $complaint->update([
                'pic_department_id' => $validated['pic_department_id'],
                'decision_status' => $validated['decision_status'],
                'rejection_reason' => $isRejected ? $validated['rejection_reason'] : null,
                'root_cause_fact' => $rootCauseSummary,
                'conclusion' => $validated['conclusion'] ?? null,
                'action_plan' => $validated['action_plan'] ?? null,
                'improvement_plan' => $validated['improvement_plan'] ?? null,
                'workflow_status' => $isRejected ? 'rejected' : 'waiting_finance',
                'resolution_type' => $isRejected ? 'tidak_ada' : $complaint->resolution_type,
                'resolution_cost' => $isRejected ? 0 : $complaint->resolution_cost,
                'closing_date' => $isRejected ? now()->toDateString() : $complaint->closing_date,
                'investigated_by' => $userId,
            ]);

            // Jika keluhan ditolak, tetap terbitkan slot approval Form Closing Complain
            if ($isRejected) {
                $closingRoles = ['Quality Control', 'Direktur Sales', 'Operation Plant Head', 'Direktur Keuangan'];
                foreach ($closingRoles as $role) {
                    $complaint->approvals()->firstOrCreate([
                        'document_type' => 'form_closing',
                        'role_label' => $role,
                    ]);
                }
            }

            // Simpan Lampiran Investigasi & Hasil Uji Lab (Foto / PDF)
            if ($request->hasFile('qc_evidences')) {
                foreach ($request->file('qc_evidences') as $file) {
                    $path = $file->store('complaints/qc', 'public');
                    $complaint->attachments()->create([
                        'stage' => 'qc_investigation',
                        'file_path' => $path,
                        'uploaded_by' => $userId,
                    ]);
                }
            }
        });

        $msg = $validated['decision_status'] === 'ditolak'
            ? 'Keluhan ditolak dan notifikasi alasan penolakan dicatat.'
            : 'Hasil investigasi disimpan. Tiket diteruskan ke Finance.';

        return back()->with('success', $msg);
    }

    // TAHAP 3: FINANCE (Bagian F)
    public function financeCheck(Request $request, Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.finance'), 403, 'Anda tidak memiliki hak akses untuk verifikasi Finance.');
        abort_unless($complaint->workflow_status === 'waiting_finance', 422, 'Status dokumen tidak valid untuk tahap Financial Check.');

        $validated = $request->validate([
            'invoice_number' => 'required|string|max:100',
            'payment_amount' => 'required|numeric|min:0',
            'payment_date' => 'nullable|date',
            'finance_notes' => 'nullable|string',
            'resolution_cost' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $complaint->update([
                'invoice_number' => $validated['invoice_number'],
                'payment_amount' => $validated['payment_amount'],
                'payment_date' => $validated['payment_date'] ?? null,
                'finance_notes' => $validated['finance_notes'] ?? null,
                'resolution_cost' => $validated['resolution_cost'] ?? 0,
                'workflow_status' => 'waiting_approval',
                'finance_checked_by' => $request->user()->id,
            ]);

            // Generate Slot Tanda Tangan Form Complain (PIC dinamis sesuai Departemen PIC)
            $complaint->loadMissing('picDepartment');
            $picLabel = $complaint->picDepartment?->name ?? 'PIC';
            $roles = ['Quality Control', $picLabel, 'Operation Plant Head', 'Direktur Sales', 'Direktur Keuangan'];
            foreach ($roles as $role) {
                $complaint->approvals()->firstOrCreate([
                    'document_type' => 'form_complain',
                    'role_label' => $role,
                ]);
            }
        });

        app(NotificationDispatcher::class)->notifyApprovalRequested($complaint, 'form_complain');

        return back()->with('success', 'Verifikasi Finance selesai. Menunggu approval Form Complain.');
    }

    // TAHAP 4: APPROVAL BERJENJANG (Form Complain & Form Closing)
    public function approve(Request $request, Complaint $complaint, ComplaintApproval $approval)
    {
        abort_unless(auth()->user()->canAccess('complaints.approve'), 403, 'Anda tidak memiliki hak akses untuk melakukan approval.');
        abort_unless($approval->complaint_id === $complaint->id, 404);

        $approval->update([
            'user_id' => $request->user()->id,
            'status' => 'approved',
            'notes' => $request->input('notes'),
            'approved_at' => now(),
        ]);

        // Cek apakah semua approval pada dokumen ini sudah disetujui
        $pendingCount = $complaint->approvals()
            ->where('document_type', $approval->document_type)
            ->where('status', 'pending')
            ->count();

        if ($pendingCount === 0) {
            if ($approval->document_type === 'form_complain') {
                $complaint->update(['workflow_status' => 'in_progress_closing']);
            } elseif ($approval->document_type === 'form_closing') {
                if ($complaint->decision_status !== 'ditolak') {
                    $complaint->update(['workflow_status' => 'closed']);
                }
                app(NotificationDispatcher::class)->notifyComplaintClosed($complaint);
            }
        }

        return back()->with('success', "Approval ({$approval->role_label}) berhasil dicatat.");
    }

    // BATALKAN APPROVAL (UNAPPROVE) AGAR DOKUMEN BISA DIREVISI / DIEDIT KEMBALI
    public function unapprove(Request $request, Complaint $complaint, ComplaintApproval $approval)
    {
        abort_unless(auth()->user()->canAccess('complaints.approve'), 403, 'Anda tidak memiliki hak akses untuk membatalkan approval.');
        abort_unless($approval->complaint_id === $complaint->id, 404);

        DB::transaction(function () use ($complaint, $approval): void {
            $approval->update([
                'user_id' => null,
                'status' => 'pending',
                'notes' => null,
                'approved_at' => null,
            ]);

            if ($approval->document_type === 'form_closing' && $complaint->workflow_status === 'closed') {
                $complaint->update(['workflow_status' => 'in_progress_closing']);
            } elseif ($approval->document_type === 'form_complain' && in_array($complaint->workflow_status, ['in_progress_closing', 'closed'], true)) {
                $complaint->update(['workflow_status' => 'waiting_approval']);
            }
        });

        return back()->with('success', "Approval ({$approval->role_label}) berhasil dibatalkan (Unapprove). Dokumen kini dapat direvisi kembali.");
    }

    // TAHAP 5: EKSEKUSI ACTION PLAN & PENGAJUAN CLOSING
    public function closeCase(Request $request, Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.revise_qc'), 403, 'Anda tidak memiliki hak akses untuk mengajukan closing.');
        abort_unless(in_array($complaint->workflow_status, ['in_progress_closing', 'rejected'], true), 422, 'Status dokumen belum siap untuk tahap closing.');

        $validated = $request->validate([
            'resolution_type' => 'required|in:tidak_ada,ganti_produk,repair',
            'resolution_cost' => 'required|numeric|min:0',
            'closing_date' => 'required|date',
            'closing_city' => 'required|string|max:100',
        ]);

        DB::transaction(function () use ($validated, $complaint) {
            $complaint->update([
                'resolution_type' => $validated['resolution_type'],
                'resolution_cost' => $validated['resolution_cost'],
                'closing_date' => $validated['closing_date'],
                'closing_city' => $validated['closing_city'],
            ]);

            // Generate Slot Tanda Tangan Form Closing Complain (tanpa Gudang)
            $roles = ['Quality Control', 'Direktur Sales', 'Operation Plant Head', 'Direktur Keuangan'];
            foreach ($roles as $role) {
                $complaint->approvals()->firstOrCreate([
                    'document_type' => 'form_closing',
                    'role_label' => $role,
                ]);
            }
        });

        app(NotificationDispatcher::class)->notifyApprovalRequested($complaint, 'form_closing');

        return back()->with('success', 'Data penyelesaian disimpan. Menunggu tanda tangan Form Closing Complain.');
    }

    // CETAK PDF FORM CUSTOMER COMPLAIN
    public function printComplainPdf(Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.print_pdf'), 403, 'Anda tidak memiliki hak akses untuk mencetak PDF.');

        $complaint->load(['items', 'categories', 'problemFactors', 'attachments.uploader', 'labTests', 'approvals.user', 'creator', 'picDepartment', 'rootCauseFacts', 'customerComplaints']);
        $pdf = Pdf::loadView('pdf.form_complain', compact('complaint'))->setPaper('a4', 'portrait');

        return $pdf->stream('Form-Complain-'.str_replace('/', '-', $complaint->complaint_number).'.pdf');
    }

    // CETAK PDF FORM CLOSING COMPLAIN
    public function printClosingPdf(Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.print_pdf'), 403, 'Anda tidak memiliki hak akses untuk mencetak PDF.');

        $complaint->load(['items', 'approvals.user']);
        $pdf = Pdf::loadView('pdf.form_closing', compact('complaint'))->setPaper('a4', 'portrait');

        return $pdf->stream('Form-Closing-'.str_replace('/', '-', $complaint->complaint_number).'.pdf');
    }

    // REVISI SALES ADMIN
    public function reviseSales(Request $request, Complaint $complaint)
    {
        abort_if($complaint->workflow_status === 'closed', 403, 'Dokumen sudah closed dan tidak dapat direvisi.');
        abort_unless(auth()->user()->canAccess('complaints.revise_sales'), 403, 'Anda tidak memiliki hak akses revisi data Sales.');

        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'project_name' => 'nullable|string|max:255',
            'po_number' => 'nullable|string|max:100',
            'so_number' => 'nullable|string|max:100',
            'complaint_date' => 'nullable|date',
            'customer_complaints' => 'required|array|min:1',
            'customer_complaints.*.title' => 'required|string|max:255',
            'customer_complaints.*.description' => 'nullable|string',
            'customer_complaints.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'customer_complaints.*.existing_image' => 'nullable|string|max:500',
            'customer_complaints.*.remove_image' => 'nullable|boolean',
            'customer_request' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_type' => 'required|string|max:255',
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.unit' => 'required|string|max:50',
            'evidences.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'delete_attachments' => 'nullable|array',
            'delete_attachments.*' => 'integer',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $summary = $this->syncCustomerComplaints($request, $complaint, $validated['customer_complaints']);

            $complaint->update([
                'customer_name' => $validated['customer_name'],
                'project_name' => $validated['project_name'] ?? null,
                'po_number' => $validated['po_number'] ?? null,
                'so_number' => $validated['so_number'] ?? null,
                'complaint_date' => $validated['complaint_date'] ?? $complaint->complaint_date,
                'customer_complaint_desc' => $summary,
                'customer_request' => $validated['customer_request'] ?? null,
            ]);

            // Perbarui daftar produk terdampak
            $complaint->items()->delete();
            foreach ($validated['items'] as $item) {
                $complaint->items()->create([
                    'product_type' => $item['product_type'],
                    'qty' => $item['qty'],
                    'unit' => $item['unit'],
                ]);
            }

            // Hapus lampiran Sales yang dicentang untuk dihapus
            if (! empty($validated['delete_attachments'])) {
                $attachmentsToDelete = $complaint->attachments()
                    ->where('stage', 'customer_evidence')
                    ->whereIn('id', $validated['delete_attachments'])
                    ->get();

                foreach ($attachmentsToDelete as $att) {
                    Storage::disk('public')->delete($att->file_path);
                    $att->delete();
                }
            }

            // Tambahkan lampiran baru jika ada
            if ($request->hasFile('evidences')) {
                foreach ($request->file('evidences') as $file) {
                    $path = $file->store('complaints/customer', 'public');
                    $complaint->attachments()->create([
                        'file_path' => $path,
                        'stage' => 'customer_evidence',
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            $this->resetComplainApprovalsIfNeeded($complaint);
        });

        return back()->with('success', 'Revisi data keluhan (Sales Admin) berhasil disimpan.');
    }

    // REVISI QC & PPIC
    public function reviseQc(Request $request, Complaint $complaint)
    {
        abort_if($complaint->workflow_status === 'closed', 403, 'Dokumen sudah closed dan tidak dapat direvisi.');
        abort_unless(auth()->user()->canAccess('complaints.revise_qc'), 403, 'Anda tidak memiliki hak akses revisi investigasi QC.');

        $validated = $request->validate([
            'pic_department_id' => 'required|exists:departments,id',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'exists:complaint_categories,id',
            'problem_ids' => 'required|array|min:1',
            'problem_ids.*' => 'exists:problem_factors,id',
            'decision_status' => 'required|in:diterima,ditolak',
            'rejection_reason' => 'required_if:decision_status,ditolak|nullable|string',
            'root_cause_facts' => 'required_if:decision_status,diterima|nullable|array|min:1',
            'root_cause_facts.*.title' => 'required_if:decision_status,diterima|nullable|string|max:255',
            'root_cause_facts.*.description' => 'nullable|string',
            'root_cause_facts.*.image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'root_cause_facts.*.existing_image' => 'nullable|string|max:500',
            'root_cause_facts.*.remove_image' => 'nullable|boolean',
            'conclusion' => 'required_if:decision_status,diterima|nullable|string',
            'action_plan' => 'required_if:decision_status,diterima|nullable|string',
            'improvement_plan' => 'required_if:decision_status,diterima|nullable|string',
            'qc_evidences.*' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'delete_attachments' => 'nullable|array',
            'delete_attachments.*' => 'integer',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $userId = auth()->id();
            $isAccepted = $validated['decision_status'] === 'diterima';

            $rootCauseSummary = $isAccepted
                ? $this->syncRootCauseFacts($request, $complaint, $validated['root_cause_facts'] ?? [])
                : null;

            if (! $isAccepted) {
                $this->clearRootCauseFacts($complaint);
            }

            $complaint->update([
                'pic_department_id' => $validated['pic_department_id'],
                'decision_status' => $validated['decision_status'],
                'rejection_reason' => $validated['decision_status'] === 'ditolak' ? $validated['rejection_reason'] : null,
                'root_cause_fact' => $rootCauseSummary,
                'conclusion' => $isAccepted ? $validated['conclusion'] : null,
                'action_plan' => $isAccepted ? $validated['action_plan'] : null,
                'improvement_plan' => $isAccepted ? $validated['improvement_plan'] : null,
                'workflow_status' => $isAccepted ? ($complaint->workflow_status === 'rejected' ? 'waiting_finance' : $complaint->workflow_status) : 'rejected',
                'resolution_type' => $isAccepted ? $complaint->resolution_type : 'tidak_ada',
                'resolution_cost' => $isAccepted ? $complaint->resolution_cost : 0,
                'closing_date' => $isAccepted ? $complaint->closing_date : ($complaint->closing_date ?? now()->toDateString()),
                'investigated_by' => $userId,
            ]);

            if (! $isAccepted) {
                $closingRoles = ['Quality Control', 'Direktur Sales', 'Operation Plant Head', 'Direktur Keuangan'];
                foreach ($closingRoles as $role) {
                    $complaint->approvals()->firstOrCreate([
                        'document_type' => 'form_closing',
                        'role_label' => $role,
                    ]);
                }
            }

            $catPivot = collect($validated['category_ids'])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $userId]]);
            $probPivot = collect($validated['problem_ids'])->mapWithKeys(fn ($id) => [$id => ['assigned_by' => $userId]]);
            $complaint->categories()->sync($catPivot);
            $complaint->problemFactors()->sync($probPivot);

            // Hapus lampiran QC yang dicentang untuk dihapus
            if (! empty($validated['delete_attachments'])) {
                $attachmentsToDelete = $complaint->attachments()
                    ->where('stage', 'qc_investigation')
                    ->whereIn('id', $validated['delete_attachments'])
                    ->get();

                foreach ($attachmentsToDelete as $att) {
                    Storage::disk('public')->delete($att->file_path);
                    $att->delete();
                }
            }

            if ($request->hasFile('qc_evidences')) {
                foreach ($request->file('qc_evidences') as $file) {
                    $path = $file->store('complaints/qc', 'public');
                    $complaint->attachments()->create([
                        'file_path' => $path,
                        'stage' => 'qc_investigation',
                        'uploaded_by' => $userId,
                    ]);
                }
            }

            $this->resetComplainApprovalsIfNeeded($complaint);
        });

        return back()->with('success', 'Revisi hasil investigasi (QC & PPIC) berhasil disimpan.');
    }

    // REVISI FINANCE
    public function reviseFinance(Request $request, Complaint $complaint)
    {
        abort_if($complaint->workflow_status === 'closed', 403, 'Dokumen sudah closed dan tidak dapat direvisi.');
        abort_unless(auth()->user()->canAccess('complaints.finance'), 403, 'Anda tidak memiliki hak akses revisi Financial Check.');

        $validated = $request->validate([
            'invoice_number' => 'required|string|max:100',
            'payment_amount' => 'required|numeric|min:0',
            'payment_date' => 'nullable|date',
            'resolution_cost' => 'nullable|numeric|min:0',
            'finance_notes' => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $complaint) {
            $complaint->update([
                'invoice_number' => $validated['invoice_number'],
                'payment_amount' => $validated['payment_amount'],
                'payment_date' => $validated['payment_date'] ?? null,
                'resolution_cost' => $validated['resolution_cost'] ?? 0,
                'finance_notes' => $validated['finance_notes'] ?? null,
            ]);

            $this->resetComplainApprovalsIfNeeded($complaint);
        });

        return back()->with('success', 'Revisi data Financial Check (Finance) berhasil disimpan.');
    }

    /**
     * @param  array<int, array<string, mixed>>  $entries
     */
    protected function syncCustomerComplaints(Request $request, Complaint $complaint, array $entries): string
    {
        $existingPaths = $complaint->customerComplaints()
            ->pluck('image_path')
            ->filter()
            ->all();

        $keptPaths = [];
        $summaryLines = [];
        $records = [];

        foreach (array_values($entries) as $index => $entry) {
            $title = trim((string) ($entry['title'] ?? ''));
            $description = trim((string) ($entry['description'] ?? ''));

            if ($title === '' && $description === '' && ! $request->hasFile("customer_complaints.{$index}.image")) {
                continue;
            }

            $imagePath = null;
            $existingImage = $entry['existing_image'] ?? null;
            $removeImage = filter_var($entry['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($request->hasFile("customer_complaints.{$index}.image")) {
                $imagePath = $request->file("customer_complaints.{$index}.image")
                    ->store('complaints/customer_complaints', 'public');
            } elseif (filled($existingImage) && ! $removeImage) {
                $imagePath = $existingImage;
                $keptPaths[] = $existingImage;
            }

            $order = count($records) + 1;
            $records[] = [
                'sort_order' => $order,
                'title' => $title !== '' ? $title : "Keluhan #{$order}",
                'image_path' => $imagePath,
                'description' => $description !== '' ? $description : null,
            ];

            $summaryLines[] = trim("{$order}. ".($title !== '' ? $title : "Keluhan #{$order}").($description !== '' ? "\n{$description}" : ''));
        }

        foreach (array_diff($existingPaths, $keptPaths) as $obsoletePath) {
            Storage::disk('public')->delete($obsoletePath);
        }

        $complaint->customerComplaints()->delete();

        foreach ($records as $record) {
            $complaint->customerComplaints()->create($record);
        }

        return $summaryLines !== [] ? implode("\n\n", $summaryLines) : '-';
    }

    /**
     * @param  array<int, array<string, mixed>>  $facts
     */
    protected function syncRootCauseFacts(Request $request, Complaint $complaint, array $facts): ?string
    {
        $existingPaths = $complaint->rootCauseFacts()
            ->pluck('image_path')
            ->filter()
            ->all();

        $keptPaths = [];
        $summaryLines = [];
        $records = [];

        foreach (array_values($facts) as $index => $fact) {
            $title = trim((string) ($fact['title'] ?? ''));
            $description = trim((string) ($fact['description'] ?? ''));

            if ($title === '' && $description === '' && ! $request->hasFile("root_cause_facts.{$index}.image")) {
                continue;
            }

            $imagePath = null;
            $existingImage = $fact['existing_image'] ?? null;
            $removeImage = filter_var($fact['remove_image'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($request->hasFile("root_cause_facts.{$index}.image")) {
                $imagePath = $request->file("root_cause_facts.{$index}.image")
                    ->store('complaints/root_causes', 'public');
            } elseif (filled($existingImage) && ! $removeImage) {
                $imagePath = $existingImage;
                $keptPaths[] = $existingImage;
            }

            $order = count($records) + 1;
            $records[] = [
                'sort_order' => $order,
                'title' => $title !== '' ? $title : "Fakta #{$order}",
                'image_path' => $imagePath,
                'description' => $description !== '' ? $description : null,
            ];

            $summaryLines[] = trim("{$order}. ".($title !== '' ? $title : "Fakta #{$order}").($description !== '' ? "\n{$description}" : ''));
        }

        // Hapus file gambar lama yang tidak lagi dipakai
        foreach (array_diff($existingPaths, $keptPaths) as $obsoletePath) {
            Storage::disk('public')->delete($obsoletePath);
        }

        $complaint->rootCauseFacts()->delete();

        foreach ($records as $record) {
            $complaint->rootCauseFacts()->create($record);
        }

        return $summaryLines !== [] ? implode("\n\n", $summaryLines) : null;
    }

    protected function clearRootCauseFacts(Complaint $complaint): void
    {
        $existingPaths = $complaint->rootCauseFacts()
            ->pluck('image_path')
            ->filter()
            ->all();

        foreach ($existingPaths as $path) {
            Storage::disk('public')->delete($path);
        }

        $complaint->rootCauseFacts()->delete();
    }

    protected function resetComplainApprovalsIfNeeded(Complaint $complaint): void
    {
        $approvals = $complaint->approvals()->where('document_type', 'form_complain');

        if ($approvals->exists()) {
            $approvals->update([
                'status' => 'pending',
                'user_id' => null,
                'approved_at' => null,
            ]);

            if ($complaint->workflow_status === 'in_progress_closing') {
                $complaint->update(['workflow_status' => 'waiting_approval']);
            }
        }
    }

    /**
     * Helper cek apakah user adalah Administrator
     */
    protected function isAdmin($user): bool
    {
        return $user && strtolower((string) $user->department) === 'admin';
    }

    protected function canEditComplaint($user, Complaint $complaint): bool
    {
        if ($this->isAdmin($user)) {
            return true;
        }

        $isLocked = in_array(strtolower((string) $complaint->workflow_status), ['closed', 'rejected'], true);

        return ! $isLocked;
    }

    public function edit(Complaint $complaint)
    {
        abort_unless($this->canEditComplaint(auth()->user(), $complaint), 403, 'Dokumen yang sudah Closed/Rejected hanya dapat diedit oleh Administrator.');

        $complaint->load(['items', 'categories', 'problemFactors']);

        $categories = ComplaintCategory::orderBy('name')->get();
        $problemFactors = ProblemFactor::orderBy('name')->get();

        return view('complaints.edit', compact('complaint', 'categories', 'problemFactors'));
    }

    public function update(Request $request, Complaint $complaint)
    {
        abort_unless($this->canEditComplaint(auth()->user(), $complaint), 403, 'Anda tidak memiliki izin mengedit dokumen ini.');

        $validated = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'project_name' => ['nullable', 'string', 'max:255'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'complaint_date' => ['required', 'date'],
            'description' => ['nullable', 'string'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['exists:complaint_categories,id'],
            'problem_factors' => ['nullable', 'array'],
            'problem_factors.*' => ['exists:problem_factors,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_type' => ['required', 'string', 'max:255'],
            'items.*.qty' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit' => ['required', 'string', 'max:50'],
        ], [
            'customer_name.required' => 'Nama customer wajib diisi.',
            'complaint_date.required' => 'Tanggal complain wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item produk.',
            'items.*.product_type.required' => 'Jenis / nama produk wajib diisi.',
            'items.*.qty.required' => 'Jumlah (qty) produk wajib diisi.',
            'items.*.unit.required' => 'Satuan produk wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $complaint) {
            $columns = Schema::getColumnListing('complaints');

            $updateData = [
                'customer_name' => $validated['customer_name'],
                'project_name' => $validated['project_name'] ?? null,
                'po_number' => $validated['po_number'] ?? null,
                'complaint_date' => $validated['complaint_date'],
            ];

            // Simpan uraian keluhan sesuai nama kolom yang tersedia di tabel complaints
            foreach (['description', 'complaint_description', 'chronology', 'notes'] as $descCol) {
                if (in_array($descCol, $columns, true)) {
                    $updateData[$descCol] = $validated['description'] ?? null;
                    break;
                }
            }

            $complaint->update($updateData);

            $complaint->categories()->sync($validated['categories'] ?? []);
            $complaint->problemFactors()->sync($validated['problem_factors'] ?? []);

            $keptIds = [];

            foreach ($validated['items'] as $row) {
                $itemPayload = [
                    'product_type' => $row['product_type'],
                    'qty' => $row['qty'],
                    'unit' => $row['unit'],
                ];

                if (! empty($row['id'])) {
                    $existingItem = $complaint->items()->where('id', $row['id'])->first();
                    if ($existingItem) {
                        $existingItem->update($itemPayload);
                        $keptIds[] = $existingItem->id;

                        continue;
                    }
                }

                $newItem = $complaint->items()->create($itemPayload);
                $keptIds[] = $newItem->id;
            }

            $complaint->items()->whereNotIn('id', $keptIds)->delete();
        });

        return redirect()
            ->route('complaints.index')
            ->with('success', "Data complain {$complaint->complaint_number} berhasil diperbarui.");
    }

    public function destroy(Complaint $complaint)
    {
        abort_unless($this->isAdmin(auth()->user()), 403, 'Hanya Administrator yang diizinkan menghapus data complain.');

        $docNumber = $complaint->complaint_number;

        DB::transaction(function () use ($complaint) {
            $complaint->categories()->detach();
            $complaint->problemFactors()->detach();

            foreach (['attachment', 'attachment_path', 'file_path', 'evidence_path'] as $fileCol) {
                if (! empty($complaint->{$fileCol}) && Storage::disk('public')->exists($complaint->{$fileCol})) {
                    Storage::disk('public')->delete($complaint->{$fileCol});
                }
            }

            $complaint->items()->delete();
            if (method_exists($complaint, 'approvals')) {
                $complaint->approvals()->delete();
            }

            $complaint->delete();
        });

        return redirect()
            ->route('complaints.index')
            ->with('success', "Dokumen complain {$docNumber} berhasil dihapus permanen.");
    }
}
