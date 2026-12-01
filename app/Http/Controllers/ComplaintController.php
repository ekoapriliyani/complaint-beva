<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ComplaintApproval;
use App\Models\ComplaintCategory;
use App\Models\ProblemFactor;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;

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
            'complaint_date'          => 'required|date',
            'customer_name'           => 'required|string|max:255',
            'project_name'            => 'nullable|string|max:255',
            'po_number'               => 'nullable|string|max:100',
            'so_number'               => 'nullable|string|max:100',
            'customer_complaint_desc' => 'required|string',
            'customer_request'        => 'nullable|string',
            'items'                   => 'required|array|min:1',
            'items.*.product_type'    => 'required|string|max:255',
            'items.*.qty'             => 'required|numeric|min:0.01',
            'items.*.unit'            => 'required|string|max:50',
            'evidences.*'             => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        DB::transaction(function () use ($validated, $request) {
            $complaint = Complaint::create([
                'complaint_number'        => Complaint::generateNumber(),
                'complaint_date'          => $validated['complaint_date'],
                'customer_name'           => $validated['customer_name'],
                'project_name'            => $validated['project_name'] ?? null,
                'po_number'               => $validated['po_number'] ?? null,
                'so_number'               => $validated['so_number'] ?? null,
                'customer_complaint_desc' => $validated['customer_complaint_desc'],
                'customer_request'        => $validated['customer_request'] ?? null,
                'workflow_status'         => 'waiting_qc_ppic',
                'created_by'              => $request->user()->id,
            ]);

            foreach ($validated['items'] as $item) {
                $complaint->items()->create([
                    'product_type' => $item['product_type'],
                    'qty'          => $item['qty'],
                    'unit'         => $item['unit'],
                ]);
            }

            if ($request->hasFile('evidences')) {
                foreach ($request->file('evidences') as $file) {
                    $path = $file->store('complaints/customer', 'public');
                    $complaint->attachments()->create([
                        'stage'       => 'customer_evidence',
                        'file_path'   => $path,
                        'uploaded_by' => $request->user()->id,
                    ]);
                }
            }
        });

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
        ]);

        $categories = ComplaintCategory::where('is_active', true)->get();
        $problemFactors = ProblemFactor::where('is_active', true)->get();

        return view('complaints.show', compact('complaint', 'categories', 'problemFactors'));
    }

    // TAHAP 2: QUALITY CONTROL & PPIC (Bagian B - E + Keputusan Terima/Tolak)
    public function investigate(Request $request, Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.revise_qc'), 403, 'Anda tidak memiliki hak akses untuk melakukan investigasi QC/PPIC.');
        abort_unless($complaint->workflow_status === 'waiting_qc_ppic', 422, 'Status dokumen tidak valid untuk tahap investigasi.');

        $validated = $request->validate([
            'decision_status'  => 'required|in:diterima,ditolak',
            'rejection_reason' => 'required_if:decision_status,ditolak|nullable|string',
            'category_ids'     => 'required|array|min:1',
            'category_ids.*'   => 'exists:complaint_categories,id',
            'problem_ids'      => 'required|array|min:1',
            'problem_ids.*'    => 'exists:problem_factors,id',
            'root_cause_fact'  => 'required_if:decision_status,diterima|nullable|string',
            'conclusion'       => 'required_if:decision_status,diterima|nullable|string',
            'action_plan'      => 'required_if:decision_status,diterima|nullable|string',
            'improvement_plan' => 'required_if:decision_status,diterima|nullable|string',
            'qc_evidences.*'   => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $userId = $request->user()->id;

            // Sync Kategori Keluhan & Faktor 4M
            $catPivot = collect($validated['category_ids'])->mapWithKeys(fn($id) => [$id => ['assigned_by' => $userId]]);
            $probPivot = collect($validated['problem_ids'])->mapWithKeys(fn($id) => [$id => ['assigned_by' => $userId]]);
            $complaint->categories()->sync($catPivot);
            $complaint->problemFactors()->sync($probPivot);

            $isRejected = $validated['decision_status'] === 'ditolak';

            $complaint->update([
                'decision_status'  => $validated['decision_status'],
                'rejection_reason' => $isRejected ? $validated['rejection_reason'] : null,
                'root_cause_fact'  => $validated['root_cause_fact'] ?? null,
                'conclusion'       => $validated['conclusion'] ?? null,
                'action_plan'      => $validated['action_plan'] ?? null,
                'improvement_plan' => $validated['improvement_plan'] ?? null,
                'workflow_status'  => $isRejected ? 'rejected' : 'waiting_finance',
                'investigated_by'  => $userId,
            ]);

            // Simpan Lampiran Investigasi & Hasil Uji Lab (Foto / PDF)
            if ($request->hasFile('qc_evidences')) {
                foreach ($request->file('qc_evidences') as $file) {
                    $path = $file->store('complaints/qc', 'public');
                    $complaint->attachments()->create([
                        'stage'       => 'qc_investigation',
                        'file_path'   => $path,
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
            'invoice_number'  => 'required|string|max:100',
            'payment_amount'  => 'required|numeric|min:0',
            'payment_date'    => 'nullable|date',
            'finance_notes'   => 'nullable|string',
            'resolution_cost' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $complaint->update([
                'invoice_number'     => $validated['invoice_number'],
                'payment_amount'     => $validated['payment_amount'],
                'payment_date'       => $validated['payment_date'] ?? null,
                'finance_notes'      => $validated['finance_notes'] ?? null,
                'resolution_cost'    => $validated['resolution_cost'] ?? 0,
                'workflow_status'    => 'waiting_approval',
                'finance_checked_by' => $request->user()->id,
            ]);

            // Generate Slot Tanda Tangan Form Complain sesuai Form Manual
            $roles = ['Quality Control', 'Gudang', 'Operation Plant Head', 'Direktur Sales', 'Direktur Keuangan'];
            foreach ($roles as $role) {
                $complaint->approvals()->firstOrCreate([
                    'document_type' => 'form_complain',
                    'role_label'    => $role,
                ]);
            }
        });

        return back()->with('success', 'Verifikasi Finance selesai. Menunggu approval Form Complain.');
    }

    // TAHAP 4: APPROVAL BERJENJANG (Form Complain & Form Closing)
    public function approve(Request $request, Complaint $complaint, ComplaintApproval $approval)
    {
        abort_unless(auth()->user()->canAccess('complaints.approve'), 403, 'Anda tidak memiliki hak akses untuk melakukan approval.');
        abort_unless($approval->complaint_id === $complaint->id, 404);

        $approval->update([
            'user_id'     => $request->user()->id,
            'status'      => 'approved',
            'notes'       => $request->input('notes'),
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
                $complaint->update(['workflow_status' => 'closed']);
            }
        }

        return back()->with('success', "Approval ({$approval->role_label}) berhasil dicatat.");
    }

    // TAHAP 5: EKSEKUSI ACTION PLAN & PENGAJUAN CLOSING
    public function closeCase(Request $request, Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.revise_qc'), 403, 'Anda tidak memiliki hak akses untuk mengajukan closing.');
        abort_unless($complaint->workflow_status === 'in_progress_closing', 422, 'Status dokumen belum siap untuk tahap closing.');

        $validated = $request->validate([
            'resolution_type' => 'required|in:tidak_ada,ganti_produk,repair',
            'resolution_cost' => 'required|numeric|min:0',
            'closing_date'    => 'required|date',
            'closing_city'    => 'required|string|max:100',
        ]);

        DB::transaction(function () use ($validated, $complaint) {
            $complaint->update([
                'resolution_type' => $validated['resolution_type'],
                'resolution_cost' => $validated['resolution_cost'],
                'closing_date'    => $validated['closing_date'],
                'closing_city'    => $validated['closing_city'],
            ]);

            // Generate Slot Tanda Tangan Form Closing Complain
            $roles = ['Gudang', 'Quality Control', 'Direktur Sales', 'Operation Plant Head', 'Direktur Keuangan'];
            foreach ($roles as $role) {
                $complaint->approvals()->firstOrCreate([
                    'document_type' => 'form_closing',
                    'role_label'    => $role,
                ]);
            }
        });

        return back()->with('success', 'Data penyelesaian disimpan. Menunggu tanda tangan Form Closing Complain.');
    }

    // CETAK PDF FORM CUSTOMER COMPLAIN
    public function printComplainPdf(Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.print_pdf'), 403, 'Anda tidak memiliki hak akses untuk mencetak PDF.');

        $complaint->load(['items', 'categories', 'problemFactors', 'attachments', 'labTests', 'approvals.user', 'creator']);
        $pdf = Pdf::loadView('pdf.form_complain', compact('complaint'))->setPaper('a4', 'portrait');
        return $pdf->stream('Form-Complain-' . str_replace('/', '-', $complaint->complaint_number) . '.pdf');
    }

    // CETAK PDF FORM CLOSING COMPLAIN
    public function printClosingPdf(Complaint $complaint)
    {
        abort_unless(auth()->user()->canAccess('complaints.print_pdf'), 403, 'Anda tidak memiliki hak akses untuk mencetak PDF.');

        $complaint->load(['items', 'approvals.user']);
        $pdf = Pdf::loadView('pdf.form_closing', compact('complaint'))->setPaper('a4', 'portrait');
        return $pdf->stream('Form-Closing-' . str_replace('/', '-', $complaint->complaint_number) . '.pdf');
    }

    // REVISI SALES ADMIN
    public function reviseSales(Request $request, Complaint $complaint)
    {
        abort_if($complaint->workflow_status === 'closed', 403, 'Dokumen sudah closed dan tidak dapat direvisi.');
        abort_unless(auth()->user()->canAccess('complaints.revise_sales'), 403, 'Anda tidak memiliki hak akses revisi data Sales.');

        $validated = $request->validate([
            'customer_name'           => 'required|string|max:255',
            'project_name'            => 'nullable|string|max:255',
            'po_number'               => 'nullable|string|max:100',
            'so_number'               => 'nullable|string|max:100',
            'complaint_date'          => 'nullable|date',
            'customer_complaint_desc' => 'required|string',
            'customer_request'        => 'nullable|string',
            'items'                   => 'required|array|min:1',
            'items.*.product_type'    => 'required|string|max:255',
            'items.*.qty'             => 'required|numeric|min:0.01',
            'items.*.unit'            => 'required|string|max:50',
            'evidences.*'             => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'delete_attachments'      => 'nullable|array',
            'delete_attachments.*'    => 'integer',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $complaint->update([
                'customer_name'           => $validated['customer_name'],
                'project_name'            => $validated['project_name'] ?? null,
                'po_number'               => $validated['po_number'] ?? null,
                'so_number'               => $validated['so_number'] ?? null,
                'complaint_date'          => $validated['complaint_date'] ?? $complaint->complaint_date,
                'customer_complaint_desc' => $validated['customer_complaint_desc'],
                'customer_request'        => $validated['customer_request'] ?? null,
            ]);

            // Perbarui daftar produk terdampak
            $complaint->items()->delete();
            foreach ($validated['items'] as $item) {
                $complaint->items()->create([
                    'product_type' => $item['product_type'],
                    'qty'          => $item['qty'],
                    'unit'         => $item['unit'],
                ]);
            }

            // Hapus lampiran Sales yang dicentang untuk dihapus
            if (!empty($validated['delete_attachments'])) {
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
                        'file_path'   => $path,
                        'stage'       => 'customer_evidence',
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
            'category_ids'         => 'required|array|min:1',
            'category_ids.*'       => 'exists:complaint_categories,id',
            'problem_ids'          => 'required|array|min:1',
            'problem_ids.*'        => 'exists:problem_factors,id',
            'decision_status'      => 'required|in:diterima,ditolak',
            'rejection_reason'     => 'required_if:decision_status,ditolak|nullable|string',
            'root_cause_fact'      => 'required_if:decision_status,diterima|nullable|string',
            'conclusion'           => 'required_if:decision_status,diterima|nullable|string',
            'action_plan'          => 'required_if:decision_status,diterima|nullable|string',
            'improvement_plan'     => 'required_if:decision_status,diterima|nullable|string',
            'qc_evidences.*'       => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:5120',
            'delete_attachments'   => 'nullable|array',
            'delete_attachments.*' => 'integer',
        ]);

        DB::transaction(function () use ($validated, $request, $complaint) {
            $userId = auth()->id();

            $complaint->update([
                'decision_status'  => $validated['decision_status'],
                'rejection_reason' => $validated['decision_status'] === 'ditolak' ? $validated['rejection_reason'] : null,
                'root_cause_fact'  => $validated['decision_status'] === 'diterima' ? $validated['root_cause_fact'] : null,
                'conclusion'       => $validated['decision_status'] === 'diterima' ? $validated['conclusion'] : null,
                'action_plan'      => $validated['decision_status'] === 'diterima' ? $validated['action_plan'] : null,
                'improvement_plan' => $validated['decision_status'] === 'diterima' ? $validated['improvement_plan'] : null,
                'investigated_by'  => $userId,
            ]);

            $catPivot = collect($validated['category_ids'])->mapWithKeys(fn($id) => [$id => ['assigned_by' => $userId]]);
            $probPivot = collect($validated['problem_ids'])->mapWithKeys(fn($id) => [$id => ['assigned_by' => $userId]]);
            $complaint->categories()->sync($catPivot);
            $complaint->problemFactors()->sync($probPivot);

            // Hapus lampiran QC yang dicentang untuk dihapus
            if (!empty($validated['delete_attachments'])) {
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
                        'file_path'   => $path,
                        'stage'       => 'qc_investigation',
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
            'invoice_number'  => 'required|string|max:100',
            'payment_amount'  => 'required|numeric|min:0',
            'payment_date'    => 'nullable|date',
            'resolution_cost' => 'nullable|numeric|min:0',
            'finance_notes'   => 'nullable|string',
        ]);

        DB::transaction(function () use ($validated, $complaint) {
            $complaint->update([
                'invoice_number'  => $validated['invoice_number'],
                'payment_amount'  => $validated['payment_amount'],
                'payment_date'    => $validated['payment_date'] ?? null,
                'resolution_cost' => $validated['resolution_cost'] ?? 0,
                'finance_notes'   => $validated['finance_notes'] ?? null,
            ]);

            $this->resetComplainApprovalsIfNeeded($complaint);
        });

        return back()->with('success', 'Revisi data Financial Check (Finance) berhasil disimpan.');
    }

    protected function resetComplainApprovalsIfNeeded(Complaint $complaint): void
    {
        $approvals = $complaint->approvals()->where('document_type', 'form_complain');

        if ($approvals->exists()) {
            $approvals->update([
                'status'      => 'pending',
                'user_id'     => null,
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
            'customer_name'        => ['required', 'string', 'max:255'],
            'project_name'         => ['nullable', 'string', 'max:255'],
            'po_number'            => ['nullable', 'string', 'max:100'],
            'complaint_date'       => ['required', 'date'],
            'description'          => ['nullable', 'string'],
            'categories'           => ['nullable', 'array'],
            'categories.*'         => ['exists:complaint_categories,id'],
            'problem_factors'      => ['nullable', 'array'],
            'problem_factors.*'    => ['exists:problem_factors,id'],
            'items'                => ['required', 'array', 'min:1'],
            'items.*.id'           => ['nullable', 'integer'],
            'items.*.product_type' => ['required', 'string', 'max:255'],
            'items.*.qty'          => ['required', 'numeric', 'min:0.01'],
            'items.*.unit'         => ['required', 'string', 'max:50'],
        ], [
            'customer_name.required'        => 'Nama customer wajib diisi.',
            'complaint_date.required'       => 'Tanggal complain wajib diisi.',
            'items.required'                => 'Minimal harus ada 1 item produk.',
            'items.*.product_type.required' => 'Jenis / nama produk wajib diisi.',
            'items.*.qty.required'          => 'Jumlah (qty) produk wajib diisi.',
            'items.*.unit.required'         => 'Satuan produk wajib diisi.',
        ]);

        DB::transaction(function () use ($validated, $complaint) {
            $columns = Schema::getColumnListing('complaints');

            $updateData = [
                'customer_name'  => $validated['customer_name'],
                'project_name'   => $validated['project_name'] ?? null,
                'po_number'      => $validated['po_number'] ?? null,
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
                    'qty'          => $row['qty'],
                    'unit'         => $row['unit'],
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
