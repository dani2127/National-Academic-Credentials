<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * When a registrar or dean leaves, the HEI Admin or the Vice President switches the account
 * off at once. Only the Vice President can switch it back on.
 */
class StaffSwitchOffTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Mail::fake();
    }

    public function test_the_vice_president_switches_off_a_dean_who_left(): void
    {
        $university = $this->makeInstitution('AAU');
        $vp = $this->makeUser('hei-vp', $university);
        $dean = $this->makeUser('hei-dean', $university);

        $this->actingAs($vp)->post(route('hei.staff.switch-off', $dean), ['reason' => 'left'])->assertSessionHas('success');

        $dean->refresh();
        $this->assertFalse($dean->is_active);
        $this->assertSame('left', $dean->switched_off_reason);
        $this->assertSame($vp->id, $dean->switched_off_by);

        // The Staff page says who, why and when
        $this->actingAs($vp)->get(route('hei.staff.index'))->assertOk()
            ->assertSee(__('Switched off'))->assertSee(__('Left the university'))->assertSee(__('Switch back on'));
    }

    public function test_a_switched_off_person_is_signed_out_and_cannot_sign_in(): void
    {
        $university = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $university);
        $registrar = $this->makeUser('hei-registrar', $university);

        // Already signed in on their own device
        $this->actingAs($registrar)->get(route('hei.dashboard'))->assertOk();

        $this->actingAs($admin)->post(route('hei.staff.switch-off', $registrar), ['reason' => 'misuse']);

        // Their next click ends the session
        $this->actingAs($registrar->fresh())->get(route('hei.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();

        // And they cannot sign in again
        $this->post(route('login'), ['email' => $registrar->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertStringContainsString('switched off', session('errors')->first('email'));
    }

    public function test_only_the_vice_president_can_switch_someone_back_on(): void
    {
        $university = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $university);
        $vp = $this->makeUser('hei-vp', $university);
        $dean = $this->makeUser('hei-dean', $university);

        $this->actingAs($admin)->post(route('hei.staff.switch-off', $dean), ['reason' => 'left']);

        $this->actingAs($admin)->post(route('hei.staff.switch-on', $dean))->assertForbidden();
        $this->assertFalse($dean->fresh()->is_active);

        $this->actingAs($vp)->post(route('hei.staff.switch-on', $dean))->assertSessionHas('success');
        $dean->refresh();
        $this->assertTrue($dean->is_active);
        $this->assertNull($dean->switched_off_at);
    }

    public function test_a_reason_is_required(): void
    {
        $university = $this->makeInstitution('AAU');
        $dean = $this->makeUser('hei-dean', $university);

        $this->actingAs($this->makeUser('hei-vp', $university))
            ->post(route('hei.staff.switch-off', $dean), [])->assertSessionHasErrors('reason');
        $this->assertTrue($dean->fresh()->is_active);
    }

    public function test_universities_cannot_switch_off_other_universities_or_vice_presidents(): void
    {
        $aau = $this->makeInstitution('AAU');
        $ju = $this->makeInstitution('JU');
        $admin = $this->makeUser('hei-admin', $aau);
        $otherDean = $this->makeUser('hei-dean', $ju);
        $vp = $this->makeUser('hei-vp', $aau);

        $this->actingAs($admin)->post(route('hei.staff.switch-off', $otherDean), ['reason' => 'left'])->assertNotFound();
        $this->actingAs($admin)->post(route('hei.staff.switch-off', $vp), ['reason' => 'left'])->assertNotFound();
        $this->actingAs($vp)->post(route('hei.staff.switch-off', $vp), ['reason' => 'left'])->assertForbidden();

        $this->assertTrue($otherDean->fresh()->is_active);
        $this->assertTrue($vp->fresh()->is_active);
    }

    public function test_the_other_managers_are_told(): void
    {
        // Real (in-memory) mailer here, so the plain emails can be read back
        config(['mail.default' => 'array']);
        Mail::clearResolvedInstances();
        app()->forgetInstance('mail.manager');
        app()->forgetInstance('mailer');

        $university = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $university);
        $vp = $this->makeUser('hei-vp', $university);
        $dean = $this->makeUser('hei-dean', $university);

        $this->actingAs($admin)->post(route('hei.staff.switch-off', $dean), ['reason' => 'left']);

        $this->assertDatabaseHas('activity_log', ['description' => 'Staff account switched off', 'causer_id' => $admin->id, 'subject_id' => $dean->id]);

        $sent = app('mailer')->getSymfonyTransport()->messages();
        $to = $sent->map(fn ($m) => $m->getOriginalMessage()->getTo()[0]->getAddress())->all();
        $this->assertSame([$vp->email], $to);   // the VP, not the HEI Admin who did it, nor the dean
        $this->assertStringContainsString($dean->email, $sent->first()->getOriginalMessage()->getTextBody());
    }
}
