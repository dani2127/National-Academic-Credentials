<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Sign-up: graduates and employers choose their role and confirm their email. University
 * staff cannot sign up publicly; staff requests made before that change can still be
 * approved or rejected by their university admin.
 */
class SelfSignupTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Notification::fake();
    }

    private function signUp(array $overrides = []): User
    {
        $this->post(route('register'), array_merge([
            'name' => 'Selam Tadesse',
            'email' => 'selam@example.com',
            'role' => 'graduate',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
        ], $overrides))->assertRedirect(route('login'));

        return User::where('email', $overrides['email'] ?? 'selam@example.com')->firstOrFail();
    }

    private function confirmLink(User $user): string
    {
        return URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id, 'hash' => sha1($user->email),
        ]);
    }

    private function tryLogin(string $email)
    {
        return $this->post(route('login'), ['email' => $email, 'password' => 'Str0ng!Passw0rd']);
    }

    public function test_a_new_account_is_off_until_the_email_is_confirmed(): void
    {
        $user = $this->signUp();

        $this->assertFalse($user->is_active);
        $this->assertSame('graduate', $user->requested_role);
        Notification::assertSentTo($user, VerifyEmail::class);

        $this->tryLogin('selam@example.com')->assertSessionHasErrors(['email' => __('Please confirm your email first. We sent a new confirmation link to :email.', ['email' => 'selam@example.com'])]);
        $this->assertGuest();
    }

    public function test_graduates_are_switched_on_by_confirming_and_find_their_record(): void
    {
        $graduate = $this->makeGraduate($this->makeInstitution(), ['email' => 'selam@example.com']);
        $user = $this->signUp();

        // The link works without being signed in
        $this->get($this->confirmLink($user))->assertRedirect(route('login'));

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('graduate'));
        $this->assertNull($user->requested_role);

        $this->tryLogin('selam@example.com');
        $this->assertAuthenticatedAs($user);
        $this->get(route('graduate.dashboard'))->assertOk();
        $this->assertSame($user->id, $graduate->fresh()->user_id);   // claimed by the confirmed email
    }

    /**
     * A staff request made before the sign-up form was closed to staff: confirmed email,
     * switched off, linked to its university, waiting for the university admin.
     */
    private function waitingStaffRequest(string $role, $university, string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'is_active' => false,
            'requested_role' => $role,
            'password' => 'Str0ng!Passw0rd',
        ]);
        $user->institutions()->attach($university->id, ['role_in_hei' => $role]);

        return $user;
    }

    public function test_staff_roles_are_not_offered_on_the_sign_up_page(): void
    {
        $page = $this->get(route('register'))->assertOk();

        foreach (['hei-registrar', 'hei-dean', 'hei-vp'] as $role) {
            $page->assertDontSee('value="'.$role.'"', false);
        }
        $page->assertDontSee('name="institution_id"', false);
        $page->assertSee(__('University staff (registrars, deans and vice presidents) do not sign up here. Your university creates your account.'));
    }

    public function test_nobody_can_sign_up_for_a_staff_role(): void
    {
        $university = $this->makeInstitution('AAU');

        foreach (['hei-registrar', 'hei-dean', 'hei-vp', 'hei-admin'] as $role) {
            $email = $role.'@example.com';
            $this->post(route('register'), [
                'name' => 'Pretend Staff', 'email' => $email, 'role' => $role, 'institution_id' => $university->id,
                'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
            ])->assertSessionHasErrors('role');

            $this->assertDatabaseMissing('users', ['email' => $email]);
        }
        $this->assertDatabaseCount('user_institution', 0);
    }

    public function test_a_staff_request_already_waiting_can_still_be_approved(): void
    {
        $university = $this->makeInstitution('AAU');
        $user = $this->waitingStaffRequest('hei-dean', $university, 'dean@example.com');

        $this->assertFalse($user->hasRole('hei-dean'));
        $this->assertFalse($user->hasRole('hei-dean'));
        $this->tryLogin('dean@example.com')->assertSessionHasErrors(['email' => __('Your email is confirmed. Your university admin still needs to approve your account.')]);

        $admin = $this->makeUser('hei-admin', $university);
        $this->actingAs($admin)->get(route('hei.staff-requests.index'))->assertOk()->assertSee('dean@example.com');
        $this->actingAs($admin)->post(route('hei.staff-requests.approve', $user))->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('hei-dean'));
    }

    public function test_nobody_can_sign_up_as_an_admin(): void
    {
        $this->post(route('register'), [
            'name' => 'Sneaky', 'email' => 'sneaky@example.com', 'role' => 'ministry-admin',
            'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'sneaky@example.com']);
    }

    public function test_another_universitys_admin_cannot_approve(): void
    {
        $aau = $this->makeInstitution('AAU');
        $user = $this->waitingStaffRequest('hei-vp', $aau, 'vp@example.com');

        $otherAdmin = $this->makeUser('hei-admin', $this->makeInstitution('JU'));
        $this->actingAs($otherAdmin)->get(route('hei.staff-requests.index'))->assertDontSee('vp@example.com');
        $this->actingAs($otherAdmin)->post(route('hei.staff-requests.approve', $user))->assertNotFound();

        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_rejected_staff_stay_off_and_leave_the_university(): void
    {
        $university = $this->makeInstitution('AAU');
        $user = $this->waitingStaffRequest('hei-registrar', $university, 'reg@example.com');

        $this->actingAs($this->makeUser('hei-admin', $university))
            ->post(route('hei.staff-requests.reject', $user))->assertSessionHas('success');

        $user->refresh();
        $this->assertFalse($user->is_active);
        $this->assertNull($user->requested_role);
        $this->assertCount(0, $user->institutions);
    }

    public function test_a_tampered_confirmation_link_is_refused(): void
    {
        $user = $this->signUp();
        $forged = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('other@example.com')]);

        $this->get($forged)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_demo_and_admin_created_accounts_still_sign_in(): void
    {
        $admin = $this->makeUser('super-admin');
        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Made By Admin', 'email' => 'made@example.com', 'role' => 'employer', 'password' => 'Str0ng!Passw0rd',
        ]);
        auth()->logout();

        $this->tryLogin('made@example.com');
        $this->assertAuthenticated();
        $this->get(route('dashboard'))->assertRedirect();   // not stopped by email verification
    }
}
