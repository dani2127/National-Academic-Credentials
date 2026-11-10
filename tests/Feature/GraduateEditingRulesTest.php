<?php

namespace Tests\Feature;

use App\Models\ApprovalWorkflow;
use App\Models\Graduate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Registrars and HEI admins enter and correct records; deans and VPs only review them.
 * Data is locked once a Dean or VP has approved it, and a corrected rejected record goes
 * back to the Dean.
 */
class GraduateEditingRulesTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Abebe', 'last_name' => 'Kebede', 'student_id_number' => 'TU/2025/0001',
            'program_name' => 'Computer Science', 'field_of_study' => 'Computer Science',
            'degree_type' => 'BSc', 'graduation_year' => '2025', 'graduation_date' => '2025-07-01',
        ], $overrides);
    }

    public function test_deans_and_vps_see_no_add_or_edit_buttons(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);

        foreach (['hei-dean', 'hei-vp'] as $role) {
            $user = $this->makeUser($role, $hei);
            $this->actingAs($user)->get(route('hei.graduates.index'))
                ->assertOk()
                ->assertDontSee(route('hei.graduates.create'))
                ->assertDontSee(route('hei.graduates.edit', $graduate));
            $this->actingAs($user)->get(route('hei.graduates.edit', $graduate))->assertForbidden();
        }
    }

    public function test_registrar_can_edit_a_record_the_dean_has_not_reviewed(): void
    {
        $hei = $this->makeInstitution();
        $graduate = $this->makeGraduate($hei);
        $registrar = $this->makeUser('hei-registrar', $hei);

        $this->actingAs($registrar)->get(route('hei.graduates.index'))->assertSee(route('hei.graduates.edit', $graduate));
        $this->actingAs($registrar)->put(route('hei.graduates.update', $graduate), $this->validData(['first_name' => 'Fixed']))
            ->assertSessionHas('success');
        $this->assertSame('Fixed', $graduate->fresh()->first_name);
    }

    public function test_approved_data_is_locked_for_everyone_at_the_university(): void
    {
        $hei = $this->makeInstitution();

        foreach ([Graduate::STATUS_DEAN_APPROVED, Graduate::STATUS_VP_APPROVED] as $i => $status) {
            $graduate = $this->makeGraduate($hei, ['status' => $status, 'student_id_number' => "L{$i}"]);
            foreach (['hei-registrar', 'hei-admin'] as $role) {
                $this->actingAs($this->makeUser($role, $hei))
                    ->put(route('hei.graduates.update', $graduate), $this->validData(['cgpa' => '4.00']))
                    ->assertForbidden();
            }
        }
    }

    public function test_corrected_rejected_record_goes_back_to_the_dean(): void
    {
        $hei = $this->makeInstitution();
        $dean = $this->makeUser('hei-dean', $hei);
        $graduate = $this->makeGraduate($hei, [
            'status' => Graduate::STATUS_VP_REJECTED,
            'dean_approved_by' => $dean->id, 'dean_approved_at' => now(),
        ]);
        $registrar = $this->makeUser('hei-registrar', $hei);

        $this->actingAs($registrar)->get(route('hei.graduates.show', $graduate))->assertSee('Correct &amp; resubmit', false);
        $this->actingAs($registrar)->put(route('hei.graduates.update', $graduate), $this->validData(['cgpa' => '3.40']))
            ->assertSessionHas('success', 'Record corrected and sent back to the Dean for review.');

        $graduate->refresh();
        $this->assertSame(Graduate::STATUS_PENDING, $graduate->status);
        $this->assertNull($graduate->dean_approved_by);   // the old approval no longer counts
        $this->assertTrue(ApprovalWorkflow::where('graduate_id', $graduate->id)->where('action', 'resubmitted')->exists());

        // It is back in the Dean's queue
        $this->assertSame([$graduate->id], $this->actingAs($dean)->get(route('hei.dashboard'))->viewData('awaiting')->pluck('id')->all());
    }
}
