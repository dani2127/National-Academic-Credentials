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
 * Sign-up: people choose their role, confirm their email, and staff roles also need
 * their university admin's approval.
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

    public function test_employers_are_switched_on_by_confirming(): void
    {
        $user = $this->signUp(['email' => 'hr@company.et', 'role' => 'employer']);
        $this->get($this->confirmLink($user));

        $this->assertTrue($user->fresh()->hasRole('employer'));
        $this->assertTrue($user->fresh()->is_active);
    }

    public function test_a_dean_needs_their_university_admin_after_confirming(): void
    {
        $university = $this->makeInstitution('AAU');
        $user = $this->signUp(['email' => 'dean@example.com', 'role' => 'hei-dean', 'institution_id' => $university->id]);
        $this->get($this->confirmLink($user));

        $user->refresh();
        $this->assertFalse($user->is_active);
        $this->assertFalse($user->hasRole('hei-dean'));
        $this->tryLogin('dean@example.com')->assertSessionHasErrors(['email' => __('Your email is confirmed. Your university admin still needs to approve your account.')]);

        $admin = $this->makeUser('hei-admin', $university);
        $this->actingAs($admin)->get(route('hei.staff-requests.index'))->assertOk()->assertSee('dean@example.com');
        $this->actingAs($admin)->post(route('hei.staff-requests.approve', $user))->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('hei-dean'));
    }

    public function test_staff_must_choose_a_university(): void
    {
        $this->post(route('register'), [
            'name' => 'No Uni', 'email' => 'nouni@example.com', 'role' => 'hei-vp',
            'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertSessionHasErrors('institution_id');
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
        $user = $this->signUp(['email' => 'vp@example.com', 'role' => 'hei-vp', 'institution_id' => $aau->id]);
        $this->get($this->confirmLink($user));

        $otherAdmin = $this->makeUser('hei-admin', $this->makeInstitution('JU'));
        $this->actingAs($otherAdmin)->get(route('hei.staff-requests.index'))->assertDontSee('vp@example.com');
        $this->actingAs($otherAdmin)->post(route('hei.staff-requests.approve', $user))->assertNotFound();

        $this->assertFalse($user->fresh()->is_active);
    }

    public function test_rejected_staff_stay_off_and_leave_the_university(): void
    {
        $university = $this->makeInstitution('AAU');
        $user = $this->signUp(['email' => 'reg@example.com', 'role' => 'hei-registrar', 'institution_id' => $university->id]);
        $this->get($this->confirmLink($user));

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
