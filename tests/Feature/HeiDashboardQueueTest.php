<?php

namespace Tests\Feature;

use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Each approver's dashboard shows what is waiting for them; deans and VPs don't add records.
 */
class HeiDashboardQueueTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    public function test_vp_sees_only_the_records_waiting_for_the_vp(): void
    {
        $aau = $this->makeInstitution('AAU');
        $this->makeGraduate($aau, ['first_name' => 'Waiting', 'last_name' => 'ForVp', 'status' => Graduate::STATUS_DEAN_APPROVED]);
        $this->makeGraduate($aau, ['first_name' => 'Still', 'last_name' => 'WithDean', 'status' => Graduate::STATUS_PENDING]);
        $this->makeGraduate($this->makeInstitution('JU'), ['first_name' => 'Other', 'last_name' => 'University', 'status' => Graduate::STATUS_DEAN_APPROVED]);

        $this->actingAs($this->makeUser('hei-vp', $aau))->get(route('hei.dashboard'))
            ->assertOk()
            ->assertSee('record is waiting for your approval')
            ->assertSee('Waiting ForVp')
            ->assertDontSee('Other University')
            ->assertSee('Review now')
            ->assertDontSee('Add Graduate');
    }

    public function test_dean_with_nothing_waiting_is_all_caught_up(): void
    {
        $aau = $this->makeInstitution('AAU');
        $this->makeGraduate($aau, ['status' => Graduate::STATUS_DEAN_APPROVED]);   // already past the Dean

        $this->actingAs($this->makeUser('hei-dean', $aau))->get(route('hei.dashboard'))
            ->assertSee('All caught up');
    }

    public function test_hei_admin_queue_skips_records_already_signed_off(): void
    {
        $aau = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $aau);
        $this->makeGraduate($aau, ['first_name' => 'Needs', 'last_name' => 'Signoff', 'status' => Graduate::STATUS_VP_APPROVED]);
        $this->makeGraduate($aau, ['first_name' => 'Already', 'last_name' => 'Signed', 'status' => Graduate::STATUS_VP_APPROVED, 'hei_approved_by' => $admin->id]);

        // The box only; the "Recent submissions" list further down shows every record
        $waiting = $this->actingAs($admin)->get(route('hei.dashboard'))->viewData('awaiting');
        $this->assertSame(['Needs Signoff'], $waiting->map(fn ($g) => "{$g->first_name} {$g->last_name}")->all());
        $this->actingAs($admin)->get(route('hei.approvals'))->assertSee('Needs Signoff')->assertDontSee('Already Signed');
    }

    public function test_registrar_has_no_approval_box_but_can_add_graduates(): void
    {
        $this->actingAs($this->makeUser('hei-registrar', $this->makeInstitution()))->get(route('hei.dashboard'))
            ->assertDontSee('waiting for your approval')
            ->assertDontSee('All caught up')
            ->assertSee('Add Graduate');
    }

    public function test_counters_separate_university_review_from_ministry(): void
    {
        $aau = $this->makeInstitution('AAU');
        foreach ([Graduate::STATUS_PENDING, Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_APPROVED] as $i => $status) {
            $this->makeGraduate($aau, ['status' => $status, 'student_id_number' => "S{$i}"]);
        }

        $response = $this->actingAs($this->makeUser('hei-registrar', $aau))->get(route('hei.dashboard'));
        $stats = $response->viewData('stats');
        $this->assertSame(2, $stats['in_review']);       // Dean + VP steps
        $this->assertSame(1, $stats['with_ministry']);   // only VP-approved records reach the Ministry
    }

    public function test_deans_and_vps_cannot_add_graduates(): void
    {
        $aau = $this->makeInstitution('AAU');

        foreach (['hei-dean', 'hei-vp'] as $role) {
            $this->actingAs($this->makeUser($role, $aau))->get(route('hei.graduates.create'))->assertForbidden();
        }
    }
}
