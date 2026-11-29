<?php

namespace Tests\Feature;

use App\Mail\StaffInvitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * A university's HEI Admin adds registrars and deans. Each person gets an invitation email
 * and chooses their own password; the link works once, for a limited time, and only for
 * the latest invitation.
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

    private function invite(User $admin, array $overrides = []): User
    {
        $this->actingAs($admin)->post(route('hei.staff.store'), array_merge([
            'name' => 'Meron Alemu',
            'email' => 'meron@aau.edu.et',
            'role' => 'hei-registrar',
        ], $overrides))->assertSessionHas('success');

        return User::where('email', $overrides['email'] ?? 'meron@aau.edu.et')->firstOrFail();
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

    public function test_the_hei_admin_adds_a_registrar_who_receives_an_invitation(): void
    {
        $aau = $this->makeInstitution('AAU');
        $admin = $this->makeUser('hei-admin', $aau);

        $staff = $this->invite($admin);

        $this->assertFalse($staff->is_active);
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
