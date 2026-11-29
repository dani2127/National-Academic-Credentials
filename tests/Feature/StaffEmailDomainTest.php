<?php

namespace Tests\Feature;

use App\Mail\StaffInvitation;
use App\Models\HigherEducationInstitution;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Staff accounts and official email: a university with an official domain only accepts
 * staff addresses on it. A university without one may use any address, but the Ministry
 * must approve each new staff member before the invitation is sent. The Ministry sees
 * every new staff account either way.
 */
class StaffEmailDomainTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Mail::fake();
    }

    /** HEI Admin adds, Vice President confirms. */
    private function addAndConfirm(HigherEducationInstitution $university, string $email): User
    {
        $this->actingAs($this->makeUser('hei-admin', $university))->post(route('hei.staff.store'), [
            'name' => 'Meron Alemu', 'email' => $email, 'role' => 'hei-registrar',
        ])->assertSessionHas('success');

        $staff = User::where('email', $email)->firstOrFail();
        $this->actingAs($this->makeUser('hei-vp', $university))
            ->post(route('hei.staff.confirm', $staff))->assertSessionHas('success');

        return $staff->fresh();
    }

    private function noDomain(string $short = 'AAU'): HigherEducationInstitution
    {
        $university = $this->makeInstitution($short);
        $university->update(['email_domain' => null]);

        return $university;
    }

    public function test_staff_must_use_the_official_domain(): void
    {
        $aau = $this->makeInstitution('AAU');   // aau.edu.et
        $admin = $this->makeUser('hei-admin', $aau);

        foreach (['meron@gmail.com', 'meron@aau.edu.et.evil.com', 'meron@notaau.edu.et'] as $email) {
            $this->actingAs($admin)->post(route('hei.staff.store'), [
                'name' => 'Meron Alemu', 'email' => $email, 'role' => 'hei-dean',
            ])->assertSessionHasErrors('email');
            $this->assertDatabaseMissing('users', ['email' => $email]);
        }

        // The domain itself and its subdomains are fine
        foreach (['meron@aau.edu.et', 'abel@staff.aau.edu.et'] as $email) {
            $this->actingAs($admin)->post(route('hei.staff.store'), [
                'name' => 'Staff Member', 'email' => $email, 'role' => 'hei-dean',
            ])->assertSessionHasNoErrors();
            $this->assertFalse(User::where('email', $email)->first()->ministry_check_required);
        }
    }

    public function test_with_an_official_domain_the_invitation_goes_out_and_the_ministry_is_informed(): void
    {
        $aau = $this->makeInstitution('AAU');
        $staff = $this->addAndConfirm($aau, 'meron@aau.edu.et');

        $this->assertTrue($staff->awaitsInvitation());
        Mail::assertSent(StaffInvitation::class, 1);

        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.staff.index'))
            ->assertOk()->assertSee('meron@aau.edu.et')->assertSee(__('Invited'))
            ->assertDontSee(route('ministry.staff.approve', $staff));
    }

    public function test_without_a_domain_any_email_works_but_the_ministry_must_approve(): void
    {
        $staff = $this->addAndConfirm($this->noDomain(), 'meron.alemu@gmail.com');

        $this->assertTrue($staff->ministry_check_required);
        $this->assertTrue($staff->awaitsMinistryStaffCheck());
        $this->assertFalse($staff->awaitsInvitation());
        Mail::assertNotSent(StaffInvitation::class);

        $ministry = $this->makeUser('ministry-admin');
        $this->actingAs($ministry)->get(route('ministry.staff.index'))
            ->assertOk()->assertSee('meron.alemu@gmail.com')->assertSee(route('ministry.staff.approve', $staff));

        $this->actingAs($ministry)->post(route('ministry.staff.approve', $staff))->assertSessionHas('success');

        $staff->refresh();
        $this->assertSame($ministry->id, $staff->ministry_approved_by);
        $this->assertTrue($staff->awaitsInvitation());
        Mail::assertSent(StaffInvitation::class, fn ($mail) => $mail->hasTo('meron.alemu@gmail.com'));
    }

    public function test_the_ministry_can_decline_and_the_account_is_removed(): void
    {
        $staff = $this->addAndConfirm($this->noDomain(), 'meron.alemu@gmail.com');

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.staff.decline', $staff))->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['email' => 'meron.alemu@gmail.com']);
        Mail::assertNotSent(StaffInvitation::class);
    }

    public function test_only_the_ministry_approves_and_only_once(): void
    {
        $university = $this->noDomain();
        $staff = $this->addAndConfirm($university, 'meron.alemu@gmail.com');

        foreach (['hei-admin', 'hei-vp', 'hei-dean', 'auditor'] as $role) {
            $this->actingAs($this->makeUser($role, $university))
                ->post(route('ministry.staff.approve', $staff))->assertForbidden();
        }
        $this->assertTrue($staff->fresh()->awaitsMinistryStaffCheck());

        $ministry = $this->makeUser('ministry-admin');
        $this->actingAs($ministry)->post(route('ministry.staff.approve', $staff))->assertSessionHas('success');
        $this->actingAs($ministry)->post(route('ministry.staff.approve', $staff))->assertNotFound();
        $this->actingAs($ministry)->post(route('ministry.staff.decline', $staff))->assertNotFound();
        Mail::assertSent(StaffInvitation::class, 1);
    }

    public function test_the_ministry_cannot_approve_before_the_vice_president(): void
    {
        $university = $this->noDomain();
        $this->actingAs($this->makeUser('hei-admin', $university))->post(route('hei.staff.store'), [
            'name' => 'Meron Alemu', 'email' => 'meron.alemu@gmail.com', 'role' => 'hei-dean',
        ]);
        $staff = User::where('email', 'meron.alemu@gmail.com')->firstOrFail();

        $this->actingAs($this->makeUser('ministry-admin'))
            ->post(route('ministry.staff.approve', $staff))->assertNotFound();
        $this->assertTrue($staff->fresh()->awaitsVpConfirmation());
    }

    public function test_the_hei_staff_page_explains_the_rule(): void
    {
        $aau = $this->makeInstitution('AAU');
        $this->actingAs($this->makeUser('hei-admin', $aau))->get(route('hei.staff.index'))
            ->assertSee(__('Only official addresses ending in @:domain are accepted.', ['domain' => 'aau.edu.et']));

        $ju = $this->noDomain('JU');
        $this->actingAs($this->makeUser('hei-admin', $ju))->get(route('hei.staff.index'))
            ->assertSee(__('Your university has no official email domain, so the Ministry also checks each new staff member.'));
    }

    public function test_the_super_admin_sets_and_clears_the_domain(): void
    {
        $aau = $this->makeInstitution('AAU');
        $admin = $this->makeUser('super-admin');

        $this->actingAs($admin)->put(route('admin.institutions.email-domain', $aau), ['email_domain' => 'AAU.EDU.ET'])
            ->assertSessionHas('success');
        $this->assertSame('aau.edu.et', $aau->fresh()->email_domain);

        foreach (['gmail.com', 'not a domain', '@aau.edu.et', 'aau'] as $bad) {
            $this->actingAs($admin)->put(route('admin.institutions.email-domain', $aau), ['email_domain' => $bad])
                ->assertSessionHasErrors('email_domain');
        }
        $this->assertSame('aau.edu.et', $aau->fresh()->email_domain);

        $this->actingAs($admin)->put(route('admin.institutions.email-domain', $aau), ['email_domain' => ''])
            ->assertSessionHas('success');
        $this->assertNull($aau->fresh()->email_domain);

        $this->actingAs($this->makeUser('hei-admin', $aau))
            ->put(route('admin.institutions.email-domain', $aau), ['email_domain' => 'evil.com'])->assertForbidden();
    }

    public function test_a_new_university_can_be_registered_with_its_domain(): void
    {
        $this->actingAs($this->makeUser('super-admin'))->post(route('admin.institutions.store'), [
            'name' => 'Hawassa University', 'short_name' => 'HU', 'institution_type' => 'University',
            'moe_registration_number' => 'MOE-HU-001', 'city' => 'Hawassa', 'region' => 'Sidama',
            'email_domain' => 'hu.edu.et',
        ])->assertSessionHas('success');

        $this->assertSame('hu.edu.et', HigherEducationInstitution::where('short_name', 'HU')->value('email_domain'));
    }
}
