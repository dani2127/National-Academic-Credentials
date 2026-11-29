<?php

namespace Tests\Feature;

use App\Mail\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * A university's HEI Admin adds registrars and deans, the Vice President confirms, and only
 * then the person gets an invitation email and chooses their own password. The link works
 * once, for a limited time, and only for the latest invitation.
 */
class StaffInvitationTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Mail::fake();
    }

    /** The HEI Admin adds a staff member (waiting for the Vice President). */
    private function add(User $admin, array $overrides = []): User
    {
        $this->actingAs($admin)->post(route('hei.staff.store'), array_merge([
            'name' => 'Meron Alemu',
            'email' => 'meron@aau.edu.et',
            'role' => 'hei-registrar',
        ], $overrides))->assertSessionHas('success');

        return User::where('email', $overrides['email'] ?? 'meron@aau.edu.et')->firstOrFail();
    }

    /** Added by the HEI Admin and confirmed by the university's Vice President. */
    private function invite(User $admin, array $overrides = []): User
    {
        $staff = $this->add($admin, $overrides);
        $vp = $this->makeUser('hei-vp', $staff->institutions->first());
        $this->actingAs($vp)->post(route('hei.staff.confirm', $staff))->assertSessionHas('success');

        return $staff->fresh();
    }

    private function sentLink(User $staff): string
    {
        $link = null;
        Mail::assertSent(StaffInvitation::class, function (StaffInvitation $mail) use ($staff, &$link) {
            if ($mail->hasTo($staff->email)) {
                $link = $mail->link;
            }

            return $mail->hasTo($staff->email);
        });

        return $link;
    }

    private function setPassword(string $link, string $password = 'Str0ng!Passw0rd')
    {
        $page = $this->get($link)->assertOk();
        preg_match('/<form method="POST" action="([^"]+)"/', $page->getContent(), $m);

        return $this->post(html_entity_decode($m[1]), [
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    public function test_a_new_staff_member_waits_for_the_vice_president_before_any_email(): void
    {
        $aau = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $aau);
        $vp = $this->makeUser('hei-vp', $aau);

        $staff = $this->add($admin);

        $this->assertTrue($staff->awaitsVpConfirmation());
        $this->assertFalse($staff->awaitsInvitation());
        $this->assertFalse($staff->is_active);
        Mail::assertNotSent(StaffInvitation::class);

        $this->actingAs($admin)->get(route('hei.staff.index'))
            ->assertOk()->assertSee(__('Waiting for the Vice President'))
            ->assertDontSee(route('hei.staff.confirm', $staff));
        $this->actingAs($vp)->get(route('hei.staff.index'))
            ->assertOk()->assertSee('meron@aau.edu.et')->assertSee(route('hei.staff.confirm', $staff));
    }

    public function test_the_vice_president_confirms_and_the_invitation_is_sent(): void
    {
        $aau = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $aau);

        $staff = $this->invite($admin);

        $this->assertFalse($staff->is_active);
        $this->assertNotNull($staff->staff_confirmed_at);
        $this->assertTrue(User::find($staff->staff_confirmed_by)->hasRole('hei-vp'));
        $this->assertFalse($staff->hasRole('hei-registrar'));
        $this->assertTrue($staff->awaitsInvitation());
        $this->assertSame($admin->id, $staff->invited_by);
        $this->assertTrue($staff->belongsToInstitution($aau->id));
        $this->assertNotEmpty($this->sentLink($staff));

        $this->actingAs($admin)->get(route('hei.staff.index'))
            ->assertOk()->assertSee('meron@aau.edu.et')->assertSee(__('Invited'));
    }

    public function test_the_invited_person_sets_a_password_and_can_sign_in(): void
    {
        $aau = $this->makeInstitution('AAU');
        $staff = $this->invite($this->makeUser('hei-admin', $aau), ['role' => 'hei-dean', 'email' => 'dean@aau.edu.et']);
        $link = $this->sentLink($staff);
        auth()->logout();

        $this->setPassword($link)->assertRedirect(route('login'));

        $staff->refresh();
        $this->assertTrue($staff->is_active);
        $this->assertTrue($staff->hasRole('hei-dean'));
        $this->assertTrue($staff->hasVerifiedEmail());
        $this->assertFalse($staff->awaitsInvitation());

        $this->post(route('login'), ['email' => 'dean@aau.edu.et', 'password' => 'Str0ng!Passw0rd']);
        $this->assertAuthenticatedAs($staff);
        $this->get(route('hei.dashboard'))->assertOk();
    }

    public function test_the_link_works_only_once(): void
    {
        $staff = $this->invite($this->makeUser('hei-admin', $this->makeInstitution('AAU')));
        $link = $this->sentLink($staff);
        auth()->logout();

        $this->setPassword($link);

        $this->get($link)->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_sending_again_replaces_the_old_link(): void
    {
        $admin = $this->makeUser('hei-admin', $this->makeInstitution('AAU'));
        $staff = $this->invite($admin);
        $oldLink = $this->sentLink($staff);

        $this->actingAs($admin)->post(route('hei.staff.resend', $staff))->assertSessionHas('success');
        Mail::assertSent(StaffInvitation::class, 2);

        $this->get($oldLink)->assertRedirect(route('login'))->assertSessionHasErrors('email');
    }

    public function test_an_expired_or_edited_link_is_refused(): void
    {
        $staff = $this->invite($this->makeUser('hei-admin', $this->makeInstitution('AAU')));
        $link = $this->sentLink($staff);
        auth()->logout();

        $this->travel(User::INVITATION_DAYS + 1)->days();
        $this->get($link)->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->travelBack();

        $this->get($link.'x')->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertFalse($staff->fresh()->is_active);
    }

    public function test_a_weak_password_is_refused(): void
    {
        $staff = $this->invite($this->makeUser('hei-admin', $this->makeInstitution('AAU')));
        $link = $this->sentLink($staff);
        auth()->logout();

        $this->setPassword($link, 'short')->assertSessionHasErrors('password');
        $this->assertFalse($staff->fresh()->is_active);
    }

    public function test_the_hei_admin_cannot_add_a_vice_president_or_another_admin(): void
    {
        $admin = $this->makeUser('hei-admin', $this->makeInstitution('AAU'));

        foreach (['hei-vp', 'hei-admin', 'ministry-admin', 'super-admin'] as $role) {
            $this->actingAs($admin)->post(route('hei.staff.store'), [
                'name' => 'Too High', 'email' => $role.'@aau.edu.et', 'role' => $role,
            ])->assertSessionHasErrors('role');

            $this->assertDatabaseMissing('users', ['email' => $role.'@aau.edu.et']);
        }
        Mail::assertNothingSent();
    }

    public function test_other_roles_cannot_add_staff(): void
    {
        $aau = $this->makeInstitution('AAU');

        foreach (['hei-registrar', 'hei-dean', 'hei-vp', 'graduate', 'employer'] as $role) {
            $this->actingAs($this->makeUser($role, $aau))->post(route('hei.staff.store'), [
                'name' => 'Not Allowed', 'email' => 'x-'.$role.'@aau.edu.et', 'role' => 'hei-registrar',
            ])->assertForbidden();
        }
        $this->assertDatabaseMissing('users', ['name' => 'Not Allowed']);
    }

    public function test_the_vice_president_can_decline_and_the_account_is_removed(): void
    {
        $aau = $this->makeInstitution('AAU');
        $staff = $this->add($this->makeUser('hei-admin', $aau));

        $this->actingAs($this->makeUser('hei-vp', $aau))
            ->post(route('hei.staff.decline', $staff))->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['email' => 'meron@aau.edu.et']);
        Mail::assertNotSent(StaffInvitation::class);
    }

    public function test_only_the_vice_president_of_that_university_or_the_super_admin_confirms(): void
    {
        $aau = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $aau);
        $staff = $this->add($admin);

        // The HEI Admin who added them and other AAU staff cannot
        foreach ([$admin, $this->makeUser('hei-dean', $aau), $this->makeUser('hei-registrar', $aau)] as $user) {
            $this->actingAs($user)->post(route('hei.staff.confirm', $staff))->assertForbidden();
        }
        // Nor can another university's Vice President
        $this->actingAs($this->makeUser('hei-vp', $this->makeInstitution('JU')))
            ->post(route('hei.staff.confirm', $staff))->assertNotFound();
        $this->assertTrue($staff->fresh()->awaitsVpConfirmation());

        // The super admin can, for a university without a Vice President
        $this->actingAs($this->makeUser('super-admin'))
            ->post(route('hei.staff.confirm', $staff))->assertSessionHas('success');
        $this->assertTrue($staff->fresh()->awaitsInvitation());
        Mail::assertSent(StaffInvitation::class, 1);
    }

    public function test_a_confirmed_staff_member_cannot_be_confirmed_or_declined_again(): void
    {
        $staff = $this->invite($this->makeUser('hei-admin', $this->makeInstitution('AAU')));
        $vp = User::find($staff->staff_confirmed_by);

        $this->actingAs($vp)->post(route('hei.staff.confirm', $staff))->assertNotFound();
        $this->actingAs($vp)->post(route('hei.staff.decline', $staff))->assertNotFound();
        Mail::assertSent(StaffInvitation::class, 1);
    }

    public function test_no_invitation_can_be_sent_again_before_the_vice_president_confirms(): void
    {
        $admin = $this->makeUser('hei-admin', $this->makeInstitution('AAU'));
        $staff = $this->add($admin);

        $this->actingAs($admin)->post(route('hei.staff.resend', $staff))->assertNotFound();
        Mail::assertNotSent(StaffInvitation::class);
    }

    public function test_the_admin_is_told_when_the_university_has_no_vice_president(): void
    {
        $admin = $this->makeUser('hei-admin', $this->makeInstitution('AAU'));

        $this->actingAs($admin)->post(route('hei.staff.store'), [
            'name' => 'Meron Alemu', 'email' => 'meron@aau.edu.et', 'role' => 'hei-dean',
        ])->assertSessionHas('success', fn ($msg) => str_contains($msg, __('Your university has no Vice President account yet, so the Ministry will confirm before the invitation is sent.')));
    }

    public function test_an_admin_sees_and_resends_only_for_their_own_university(): void
    {
        $staff = $this->invite($this->makeUser('hei-admin', $this->makeInstitution('AAU')));
        $otherAdmin = $this->makeUser('hei-admin', $this->makeInstitution('JU'));

        $this->actingAs($otherAdmin)->get(route('hei.staff.index'))->assertDontSee('meron@aau.edu.et');
        $this->actingAs($otherAdmin)->post(route('hei.staff.resend', $staff))->assertNotFound();
        Mail::assertSent(StaffInvitation::class, 1);
    }

    public function test_an_email_already_in_use_is_refused(): void
    {
        $admin = $this->makeUser('hei-admin', $this->makeInstitution('AAU'));
        User::factory()->create(['email' => 'taken@aau.edu.et']);

        $this->actingAs($admin)->post(route('hei.staff.store'), [
            'name' => 'Duplicate', 'email' => 'taken@aau.edu.et', 'role' => 'hei-dean',
        ])->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_the_old_staff_requests_page_points_to_the_staff_page(): void
    {
        $admin = $this->makeUser('hei-admin', $this->makeInstitution('AAU'));

        $this->actingAs($admin)->get(route('hei.staff-requests.index'))->assertRedirect(route('hei.staff.index'));
    }
}
