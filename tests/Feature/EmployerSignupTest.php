<?php

namespace Tests\Feature;

use App\Models\EmployerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * Employers sign up for an organisation (TIN, trade license, contact person); after confirming
 * their email they wait until the Ministry checks the documents.
 */
class EmployerSignupTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Notification::fake();
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Hana Bekele',
            'email' => 'hr@awash.et',
            'role' => 'employer',
            'password' => 'Str0ng!Passw0rd',
            'password_confirmation' => 'Str0ng!Passw0rd',
            'organization_name' => 'Awash Bank S.C.',
            'organization_type' => 'bank',
            'tin' => '0012345678',
            'contact_title' => 'HR Manager',
            'contact_phone' => '+251 911 234 567',
            'license' => UploadedFile::fake()->create('license.pdf', 300, 'application/pdf'),
        ], $overrides);
    }

    /** Signed up and email confirmed: what the Ministry sees in its list. */
    private function confirmedEmployer(): User
    {
        $this->post(route('register'), $this->form())->assertRedirect(route('login'));
        $user = User::where('email', 'hr@awash.et')->firstOrFail();
        $this->get(URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]));

        return $user->fresh();
    }

    public function test_the_organisation_details_and_license_are_required(): void
    {
        $this->post(route('register'), $this->form(['tin' => '', 'license' => null, 'organization_name' => '']))
            ->assertSessionHasErrors(['tin', 'license', 'organization_name']);
        $this->post(route('register'), $this->form(['tin' => '12345']))->assertSessionHasErrors('tin');
        $this->post(route('register'), $this->form(['license' => UploadedFile::fake()->create('virus.exe', 10)]))->assertSessionHasErrors('license');

        $this->assertDatabaseMissing('users', ['email' => 'hr@awash.et']);
    }

    public function test_graduates_do_not_need_organisation_details(): void
    {
        $this->post(route('register'), [
            'name' => 'Selam', 'email' => 'selam@example.com', 'role' => 'graduate',
            'password' => 'Str0ng!Passw0rd', 'password_confirmation' => 'Str0ng!Passw0rd',
        ])->assertSessionHasNoErrors();
    }

    public function test_confirming_the_email_still_waits_for_the_ministry(): void
    {
        $user = $this->confirmedEmployer();

        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertFalse($user->is_active);
        $this->assertFalse($user->hasRole('employer'));
        $this->assertSame('0012345678', $user->employerProfile->tin);

        auth()->logout();
        $this->post(route('login'), ['email' => 'hr@awash.et', 'password' => 'Str0ng!Passw0rd'])
            ->assertSessionHasErrors(['email' => __("Your email is confirmed. The Ministry of Education is checking your organisation's documents; you will get an email once your account is approved.")]);
        $this->assertGuest();
    }

    public function test_ministry_reviews_the_license_and_approves(): void
    {
        $user = $this->confirmedEmployer();
        auth()->logout();
        $profile = $user->employerProfile;
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->get(route('ministry.employer-requests.index'))
            ->assertOk()->assertSee('Awash Bank S.C.')->assertSee('0012345678');
        $this->actingAs($ministry)->get(route('ministry.employer-requests.license', $profile))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($ministry)->post(route('ministry.employer-requests.approve', $profile))->assertSessionHas('success');

        $user->refresh();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('employer'));
        $this->assertSame(EmployerProfile::STATUS_APPROVED, $profile->fresh()->status);
        $this->assertSame($ministry->id, $profile->fresh()->reviewed_by);

        // Gone from the waiting list
        $this->actingAs($ministry)->post(route('ministry.employer-requests.approve', $profile))->assertNotFound();
    }

    public function test_rejecting_needs_a_reason_and_keeps_the_account_off(): void
    {
        $user = $this->confirmedEmployer();
        auth()->logout();
        $profile = $user->employerProfile;
        $ministry = $this->makeUser('ministry-admin');

        $this->actingAs($ministry)->post(route('ministry.employer-requests.reject', $profile), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->actingAs($ministry)->post(route('ministry.employer-requests.reject', $profile), ['reason' => 'TIN does not match the license']);

        $this->assertFalse($user->fresh()->is_active);
        $this->assertFalse($user->fresh()->hasRole('employer'));
        $this->assertSame('TIN does not match the license', $profile->fresh()->rejection_reason);
    }

    public function test_only_the_ministry_sees_requests_and_licenses(): void
    {
        $profile = $this->confirmedEmployer()->employerProfile;
        auth()->logout();

        foreach (['employer', 'hei-admin', 'graduate'] as $role) {
            $this->actingAs($this->makeUser($role))->get(route('ministry.employer-requests.license', $profile))->assertForbidden();
        }
    }

    public function test_unconfirmed_sign_ups_are_not_in_the_list_yet(): void
    {
        $this->post(route('register'), $this->form());
        $this->assertSame(0, EmployerProfile::awaitingReview()->count());

        $this->actingAs($this->makeUser('ministry-admin'))->get(route('ministry.employer-requests.index'))
            ->assertDontSee('Awash Bank S.C.');
    }

    /** An employer account from before this check: active, with the role, but no organisation. */
    private function oldEmployer(): User
    {
        $user = User::factory()->create(['is_active' => true, 'email' => 'tedy@example.com']);
        $user->assignRole('employer');

        return $user;
    }

    public function test_existing_employers_without_an_organisation_are_locked_out_of_verification(): void
    {
        $user = $this->oldEmployer();

        foreach (['employer.dashboard', 'employer.verify', 'employer.verify.history', 'employer.subscriptions.index'] as $route) {
            $this->actingAs($user)->get(route($route))->assertRedirect(route('employer.organisation'));
        }
        $this->actingAs($user)->get(route('employer.organisation'))->assertOk()->assertSee(__('Send for approval'));
        $this->assertFalse($user->canLookupByFayda());
    }

    public function test_existing_employer_submits_documents_and_the_ministry_approves(): void
    {
        $user = $this->oldEmployer();
        $form = array_intersect_key($this->form(), array_flip(['organization_name', 'organization_type', 'tin', 'contact_title', 'contact_phone', 'license']));

        $this->actingAs($user)->post(route('employer.organisation.store'), $form)->assertRedirect(route('employer.organisation'));
        $this->actingAs($user->fresh())->get(route('employer.organisation'))->assertSee(__('Waiting for the Ministry of Education'));
        $this->actingAs($user->fresh())->get(route('employer.dashboard'))->assertRedirect(route('employer.organisation'));

        $profile = $user->fresh()->employerProfile;
        $this->assertSame(1, EmployerProfile::awaitingReview()->count());   // shows up for the Ministry

        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.employer-requests.approve', $profile))->assertSessionHas('success');

        $user = $user->fresh();
        $this->assertTrue($user->is_active);
        $this->assertTrue($user->isApprovedEmployer());
        $this->actingAs($user)->get(route('employer.dashboard'))->assertOk();
    }

    public function test_a_rejected_existing_employer_can_correct_and_resubmit(): void
    {
        $user = $this->oldEmployer();
        $form = array_intersect_key($this->form(), array_flip(['organization_name', 'organization_type', 'tin', 'contact_title', 'contact_phone', 'license']));
        $this->actingAs($user)->post(route('employer.organisation.store'), $form);
        $profile = $user->fresh()->employerProfile;

        $this->actingAs($this->makeUser('ministry-admin'))->post(route('ministry.employer-requests.reject', $profile), ['reason' => 'License expired']);

        $this->actingAs($user->fresh())->get(route('employer.organisation'))->assertSee('License expired')->assertSee(__('Send for approval'));
        $form['license'] = UploadedFile::fake()->create('new-license.pdf', 200, 'application/pdf');
        $this->actingAs($user->fresh())->post(route('employer.organisation.store'), $form);

        $this->assertSame(EmployerProfile::STATUS_PENDING, $profile->fresh()->status);
        $this->assertNull($profile->fresh()->rejection_reason);
    }

    public function test_a_waiting_or_approved_organisation_cannot_be_replaced(): void
    {
        $user = $this->makeUser('employer');   // approved
        $form = array_intersect_key($this->form(), array_flip(['organization_name', 'organization_type', 'tin', 'contact_title', 'contact_phone', 'license']));

        $this->actingAs($user)->post(route('employer.organisation.store'), $form);

        $this->assertSame('Test Employer PLC', $user->fresh()->employerProfile->organization_name);
        $this->assertTrue($user->fresh()->isApprovedEmployer());
    }
}
