<?php

namespace Tests\Feature;

use App\Domain\Academics\Actions\SaveGradingScale;
use App\Livewire\Admin\AcademicSessionConfiguration;
use App\Livewire\Admin\ClassroomConfiguration;
use App\Livewire\Admin\DepartmentConfiguration;
use App\Livewire\Admin\GradeScaleConfiguration;
use App\Livewire\Admin\PaymentChargesConfiguration;
use App\Models\AcademicSession;
use App\Models\Classroom;
use App\Models\Department;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AcademyConfigurationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
    }

    private function admin(): User
    {
        $user = User::factory()->create(['status' => 'active']);
        $user->assignRole('Academy Admin');

        return $user;
    }

    public function test_only_super_admin_can_update_payment_charge_settings(): void
    {
        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->assignRole('Super Admin');

        Livewire::actingAs($superAdmin)
            ->test(PaymentChargesConfiguration::class)
            ->set('paymentSettings.gateway_charge_percentage', '3.00')
            ->set('paymentSettings.gateway_vat_percentage', '7.50')
            ->set('paymentSettings.academy_profit_percentage', '25.00')
            ->set('paymentSettings.academy_vat_percentage', '7.50')
            ->call('savePaymentSettings')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('payment_settings', [
            'gateway_charge_percentage' => '3.00',
            'gateway_vat_percentage' => '7.50',
            'academy_profit_percentage' => '25.00',
            'academy_vat_percentage' => '7.50',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.academy.payment-charges'))
            ->assertForbidden();
    }

    public function test_admin_can_open_configuration_route(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.academy.configuration'))
            ->assertOk();
    }

    public function test_student_cannot_open_configuration_route(): void
    {
        $student = User::factory()->create(['status' => 'active']);
        $student->assignRole('Student');

        $this->actingAs($student)
            ->get(route('admin.academy.configuration'))
            ->assertForbidden();
    }

    public function test_admin_can_open_each_configuration_screen(): void
    {
        $admin = $this->admin();

        $pages = [
            route('admin.academy.profile'),
            route('admin.academy.session'),
            route('admin.academy.grade-scale'),
        ];

        foreach ($pages as $page) {
            $this->actingAs($admin)->get($page)->assertOk();
        }

        $superAdmin = User::factory()->create(['status' => 'active']);
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin)
            ->get(route('admin.academy.payment-charges'))
            ->assertOk();
    }

    public function test_admin_can_open_department_and_classroom_screens(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.departments'))
            ->assertOk()
            ->assertSeeText('Departments');

        $this->actingAs($admin)
            ->get(route('admin.classrooms'))
            ->assertOk()
            ->assertSeeText('Classrooms');
    }

    public function test_admin_can_create_academic_session_and_archive_it(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(AcademicSessionConfiguration::class)
            ->set('session.name', '2026/2027')
            ->set('session.code', '2026-2027')
            ->set('session.starts_on', '2026-09-01')
            ->set('session.ends_on', '2027-07-31')
            ->set('session.is_current', true)
            ->call('saveSession')
            ->assertHasNoErrors();

        $session = AcademicSession::where('code', '2026-2027')->firstOrFail();
        $this->assertTrue($session->is_current);
        $this->assertSame('active', $session->status);

        Livewire::actingAs($admin)
            ->test(AcademicSessionConfiguration::class)
            ->call('archiveSession', $session->id);

        $this->assertSame('archived', $session->refresh()->status);
        $this->assertFalse($session->is_current);
    }

    public function test_duplicate_codes_are_rejected(): void
    {
        Department::create(['name' => 'ICT', 'code' => 'ICT', 'is_active' => true]);

        Livewire::actingAs($this->admin())
            ->test(DepartmentConfiguration::class)
            ->set('department.name', 'Duplicate ICT')
            ->set('department.code', 'ICT')
            ->call('saveDepartment')
            ->assertHasErrors(['department.code']);
    }

    public function test_classroom_validation_enforces_positive_capacity(): void
    {
        Livewire::actingAs($this->admin())
            ->test(ClassroomConfiguration::class)
            ->set('classroom.name', 'Lab 1')
            ->set('classroom.code', 'LAB-1')
            ->set('classroom.capacity', 0)
            ->call('saveClassroom')
            ->assertHasErrors(['classroom.capacity']);
    }

    public function test_grading_scale_accepts_complete_non_overlapping_bands(): void
    {
        $scale = app(SaveGradingScale::class)->execute([
            'name' => 'Standard',
            'code' => 'STANDARD',
            'minimum_score' => '0.00',
            'maximum_score' => '100.00',
            'status' => 'active',
        ], [
            ['grade' => 'A', 'minimum_score' => '70.00', 'maximum_score' => '100.00', 'remark' => null],
            ['grade' => 'B', 'minimum_score' => '50.00', 'maximum_score' => '69.99', 'remark' => null],
            ['grade' => 'C', 'minimum_score' => '0.00', 'maximum_score' => '49.99', 'remark' => null],
        ]);

        $this->assertCount(3, $scale->items);
    }

    public function test_admin_can_save_a_grade_scale_from_its_configuration_screen(): void
    {
        Livewire::actingAs($this->admin())
            ->test(GradeScaleConfiguration::class)
            ->set('gradingScale.name', 'Standard')
            ->set('gradingScale.code', 'STANDARD')
            ->set('gradingItems', [
                ['grade' => 'A', 'minimum_score' => '70.00', 'maximum_score' => '100.00', 'remark' => 'Excellent'],
                ['grade' => 'B', 'minimum_score' => '50.00', 'maximum_score' => '69.99', 'remark' => 'Very good'],
                ['grade' => 'C', 'minimum_score' => '0.00', 'maximum_score' => '49.99', 'remark' => 'Pass'],
            ])
            ->call('saveGradingScale')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('grading_scales', [
            'name' => 'Standard',
            'code' => 'STANDARD',
        ]);
    }

    public function test_grading_scale_rejects_overlapping_bands(): void
    {
        $this->expectException(ValidationException::class);

        app(SaveGradingScale::class)->execute([
            'name' => 'Overlap',
            'code' => 'OVERLAP',
            'minimum_score' => '0.00',
            'maximum_score' => '100.00',
            'status' => 'active',
        ], [
            ['grade' => 'A', 'minimum_score' => '60.00', 'maximum_score' => '100.00', 'remark' => null],
            ['grade' => 'B', 'minimum_score' => '50.00', 'maximum_score' => '70.00', 'remark' => null],
            ['grade' => 'C', 'minimum_score' => '0.00', 'maximum_score' => '49.99', 'remark' => null],
        ]);
    }

    public function test_grading_scale_rejects_gaps(): void
    {
        $this->expectException(ValidationException::class);

        app(SaveGradingScale::class)->execute([
            'name' => 'Gap',
            'code' => 'GAP',
            'minimum_score' => '0.00',
            'maximum_score' => '100.00',
            'status' => 'active',
        ], [
            ['grade' => 'A', 'minimum_score' => '71.00', 'maximum_score' => '100.00', 'remark' => null],
            ['grade' => 'F', 'minimum_score' => '0.00', 'maximum_score' => '70.00', 'remark' => null],
        ]);
    }

    public function test_archive_actions_preserve_records(): void
    {
        $department = Department::create(['name' => 'Business', 'code' => 'BUS', 'is_active' => true]);
        $classroom = Classroom::create(['name' => 'Room A', 'code' => 'ROOM-A', 'status' => 'active']);

        Livewire::actingAs($this->admin())
            ->test(DepartmentConfiguration::class)
            ->call('archiveDepartment', $department->id)
            ->assertHasNoErrors();

        Livewire::actingAs($this->admin())
            ->test(ClassroomConfiguration::class)
            ->call('archiveClassroom', $classroom->id)
            ->assertHasNoErrors();

        $this->assertFalse($department->refresh()->is_active);
        $this->assertSame('archived', $classroom->refresh()->status);
    }
}
