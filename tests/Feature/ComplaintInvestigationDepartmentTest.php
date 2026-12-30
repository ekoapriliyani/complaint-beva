<?php

use App\Models\Complaint;
use App\Models\ComplaintCategory;
use App\Models\Department;
use App\Models\ProblemFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createAdminUser(): User
{
    return User::factory()->create([
        'department' => 'admin',
    ]);
}

function createWaitingQcComplaint(User $user): Complaint
{
    return Complaint::create([
        'complaint_number' => Complaint::generateNumber(),
        'complaint_date' => now()->toDateString(),
        'customer_name' => 'PT Customer Uji',
        'customer_complaint_desc' => 'Produk tidak sesuai spesifikasi',
        'workflow_status' => 'waiting_qc_ppic',
        'created_by' => $user->id,
    ]);
}

test('qc investigation panel renders active departments dropdown above decision status', function () {
    $user = createAdminUser();
    $complaint = createWaitingQcComplaint($user);

    $activeDept = Department::create([
        'code' => 'prod',
        'name' => 'Produksi',
        'is_active' => true,
    ]);

    Department::create([
        'code' => 'inactive_dept',
        'name' => 'Departemen Nonaktif',
        'is_active' => false,
    ]);

    $response = $this->actingAs($user)->get(route('complaints.show', $complaint));

    $response->assertSuccessful();
    $response->assertSeeInOrder([
        'Departemen PIC Keluhan',
        $activeDept->name,
        'Keputusan Status Keluhan',
    ]);
    $response->assertDontSee('Departemen Nonaktif');
});

test('qc investigation saves selected pic department and requires pic_department_id', function () {
    $user = createAdminUser();
    $complaint = createWaitingQcComplaint($user);

    $department = Department::create([
        'code' => 'qc',
        'name' => 'Quality Control',
        'is_active' => true,
    ]);
    $category = ComplaintCategory::create(['name' => 'Kualitas', 'is_active' => true]);
    $problem = ProblemFactor::create(['name' => 'Machine', 'is_active' => true]);

    $this->actingAs($user)
        ->put(route('complaints.investigate', $complaint), [
            'decision_status' => 'diterima',
            'category_ids' => [$category->id],
            'problem_ids' => [$problem->id],
            'root_cause_fact' => 'Fakta uji',
            'conclusion' => 'Kesimpulan uji',
            'action_plan' => 'Action plan uji',
            'improvement_plan' => 'Improvement uji',
        ])
        ->assertSessionHasErrors('pic_department_id');

    $this->actingAs($user)
        ->put(route('complaints.investigate', $complaint), [
            'pic_department_id' => $department->id,
            'decision_status' => 'diterima',
            'category_ids' => [$category->id],
            'problem_ids' => [$problem->id],
            'root_cause_fact' => 'Fakta uji',
            'conclusion' => 'Kesimpulan uji',
            'action_plan' => 'Action plan uji',
            'improvement_plan' => 'Improvement uji',
        ])
        ->assertRedirect();

    $complaint->refresh();
    expect($complaint->pic_department_id)->toBe($department->id);
    expect($complaint->workflow_status)->toBe('waiting_finance');
});

test('revising qc investigation updates pic department', function () {
    $user = createAdminUser();
    $deptOld = Department::create(['code' => 'ppic', 'name' => 'PPIC', 'is_active' => true]);
    $deptNew = Department::create(['code' => 'wh', 'name' => 'Gudang', 'is_active' => true]);
    $category = ComplaintCategory::create(['name' => 'Pengiriman', 'is_active' => true]);
    $problem = ProblemFactor::create(['name' => 'Method', 'is_active' => true]);

    $complaint = Complaint::create([
        'complaint_number' => Complaint::generateNumber(),
        'complaint_date' => now()->toDateString(),
        'customer_name' => 'PT Customer Revisi',
        'customer_complaint_desc' => 'Salah kirim',
        'pic_department_id' => $deptOld->id,
        'decision_status' => 'diterima',
        'workflow_status' => 'waiting_finance',
        'created_by' => $user->id,
    ]);

    $this->actingAs($user)
        ->put(route('complaints.revise.qc', $complaint), [
            'pic_department_id' => $deptNew->id,
            'decision_status' => 'diterima',
            'category_ids' => [$category->id],
            'problem_ids' => [$problem->id],
            'root_cause_fact' => 'Fakta revisi',
            'conclusion' => 'Kesimpulan revisi',
            'action_plan' => 'Action plan revisi',
            'improvement_plan' => 'Improvement revisi',
        ])
        ->assertRedirect();

    expect($complaint->fresh()->pic_department_id)->toBe($deptNew->id);
});
