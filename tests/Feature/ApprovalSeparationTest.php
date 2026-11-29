<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Separation of duties in the approval chain: whoever entered a record cannot approve it,
 * the Dean and Vice President steps need two different people, a newly invited staff
 * account waits before approving, and nobody who approved at the university can give the
 * Ministry approval.
 */
class ApprovalSeparationTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
        Mail::fake();
    }

    /** One account holding several roles (possible through the super admin's user page). */
    private function personWithRoles(array $roles, $university): User
    {
        $user = $this->makeUser(array_shift($roles), $university);
        foreach ($roles as $role) {
            $user->assignRole($role);
        }

        return $user;
    }

    public function test_whoever_entered_a_record_cannot_approve_it(): void
    {
        $aau = $this->makeInstitution('AAU');
        $person = $this->personWithRoles(['hei-registrar', 'hei-dean'], $aau);
        $graduate = $this->makeGraduate($aau, ['submitted_by' => $person->id]);

        $this->actingAs($person)->post(route('hei.graduates.approve', $graduate))
            ->assertSessionHas('error', __('You entered this record, so someone else must approve it.'));
        $this->assertSame(Graduate::STATUS_PENDING, $graduate->fresh()->status);

        // It is not in their queue, and the record page says why there is no Approve button
        $this->actingAs($person)->get(route('hei.approvals'))->assertDontSee(route('hei.graduates.show', $graduate));
        $this->actingAs($person)->get(route('hei.graduates.show', $graduate))
            ->assertSee(__('You entered this record, so someone else must approve it.'))
            ->assertDontSee(route('hei.graduates.approve', $graduate));

        // Another Dean has it in their queue and can approve it
        $otherDean = $this->makeUser('hei-dean', $aau);
        $this->actingAs($otherDean)->get(route('hei.approvals'))->assertSee(route('hei.graduates.show', $graduate));
        $this->actingAs($otherDean)->post(route('hei.graduates.approve', $graduate));
        $this->assertSame(Graduate::STATUS_DEAN_APPROVED, $graduate->fresh()->status);
    }

    public function test_the_dean_and_the_vice_president_must_be_different_people(): void
    {
        $aau = $this->makeInstitution('AAU');
        $person = $this->personWithRoles(['hei-dean', 'hei-vp'], $aau);
        $graduate = $this->makeGraduate($aau);

        $this->actingAs($person)->post(route('hei.graduates.approve', $graduate));
        $this->assertSame(Graduate::STATUS_DEAN_APPROVED, $graduate->fresh()->status);

        $this->actingAs($person)->post(route('hei.graduates.approve', $graduate))
            ->assertSessionHas('error', __('You approved this record as Dean, so a different person must approve it as Vice President.'));
        $this->assertSame(Graduate::STATUS_DEAN_APPROVED, $graduate->fresh()->status);

        $this->actingAs($this->makeUser('hei-vp', $aau))->post(route('hei.graduates.approve', $graduate));
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);
    }

    public function test_a_university_approver_cannot_also_give_the_ministry_approval(): void
    {
        $aau = $this->makeInstitution('AAU');
        $superAdmin = $this->makeUser('super-admin');
        $graduate = $this->makeGraduate($aau, ['status' => Graduate::STATUS_DEAN_APPROVED, 'dean_approved_by' => $this->makeUser('hei-dean', $aau)->id]);

        // The super admin pushes the university step through (override) ...
        $this->actingAs($superAdmin)->post(route('hei.graduates.approve', $graduate));
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);

        // ... so cannot also issue the certificate
        $this->actingAs($superAdmin)->post(route('ministry.credentials.approve', $graduate))
            ->assertSessionHas('error', __('You approved this record at the university, so another Ministry officer must give the final approval.'));
        $this->actingAs($superAdmin)->get(route('ministry.credentials.show', $graduate))
            ->assertSee(__('You approved this record at the university, so another Ministry officer must give the final approval.'))
            ->assertDontSee(route('ministry.credentials.approve', $graduate));
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);

        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.credentials.approve', $graduate));
        $this->assertSame(Graduate::STATUS_MOE_APPROVED, $graduate->fresh()->status);
    }

    public function test_a_newly_invited_staff_account_waits_before_approving(): void
    {
        $aau = $this->makeInstitution('AAU');
        $dean = $this->makeUser('hei-dean', $aau);
        // Joined by invitation and set the password just now
        $dean->forceFill(['invited_by' => $this->makeUser('hei-admin', $aau)->id, 'email_verified_at' => now()])->save();
        $graduate = $this->makeGraduate($aau);

        $this->actingAs($dean)->post(route('hei.graduates.approve', $graduate))->assertSessionHas('error');
        $this->assertSame(Graduate::STATUS_PENDING, $graduate->fresh()->status);
        $this->actingAs($dean)->get(route('hei.graduates.show', $graduate))->assertSee(__('New staff accounts can approve records from'), false);

        $this->travel(config('nacvs.new_staff_wait_hours') + 1)->hours();

        $this->actingAs($dean)->post(route('hei.graduates.approve', $graduate))->assertSessionHas('success');
        $this->assertSame(Graduate::STATUS_DEAN_APPROVED, $graduate->fresh()->status);
    }

    public function test_the_wait_can_be_switched_off_and_does_not_affect_other_accounts(): void
    {
        $aau = $this->makeInstitution('AAU');
        $graduate = $this->makeGraduate($aau);

        // An account made by the super admin (not invited) never waits
        $this->actingAs($this->makeUser('hei-dean', $aau))->post(route('hei.graduates.approve', $graduate))->assertSessionHas('success');

        config(['nacvs.new_staff_wait_hours' => 0]);
        $vp = $this->makeUser('hei-vp', $aau);
        $vp->forceFill(['invited_by' => $this->makeUser('hei-admin', $aau)->id, 'email_verified_at' => now()])->save();

        $this->actingAs($vp)->post(route('hei.graduates.approve', $graduate))->assertSessionHas('success');
        $this->assertSame(Graduate::STATUS_VP_APPROVED, $graduate->fresh()->status);
    }
}
