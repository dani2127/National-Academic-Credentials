<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\TalentConsent;
use App\Models\TalentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * "Let employers find me": off by default, turned on only by the graduate's own active
 * choice, withdrawable at any time, and every change recorded as proof
 * (Personal Data Protection Proclamation No. 1321/2024, Art. 7(2)(a) and Art. 8).
 */
class TalentOptInTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /** @return array{0: User, 1: Graduate} */
    private function graduateWithCredential(string $status = Graduate::STATUS_MOE_APPROVED): array
    {
        $user = $this->makeUser('graduate');
        $graduate = $this->makeGraduate($this->makeInstitution('AAU'), [
            'user_id' => $user->id, 'status' => $status, 'cgpa' => 3.62,
        ]);

        return [$user, $graduate];
    }

    private function turnOn(User $user, array $extra = [])
    {
        return $this->actingAs($user)->post(route('graduate.talent.update'), array_merge(['action' => 'on', 'agree' => '1'], $extra));
    }

    public function test_it_is_off_until_the_graduate_turns_it_on(): void
    {
        [$user] = $this->graduateWithCredential();

        $this->actingAs($user)->get(route('graduate.talent'))->assertOk()
            ->assertSee(__('Off: employers cannot find you'))
            ->assertSee(__('Before you decide'));
        $this->assertSame(0, TalentProfile::visibleToEmployers()->count());
    }

    public function test_turning_on_needs_i_agree(): void
    {
        [$user] = $this->graduateWithCredential();

        $this->actingAs($user)->post(route('graduate.talent.update'), ['action' => 'on'])->assertSessionHasErrors('agree');

        $this->assertSame(0, TalentProfile::visibleToEmployers()->count());
        $this->assertSame(0, TalentConsent::count());
    }

    public function test_turning_on_lists_the_graduate_and_records_the_consent(): void
    {
        [$user, $graduate] = $this->graduateWithCredential();

        $this->turnOn($user, ['show_cgpa' => '1', 'about' => 'Looking for software jobs.'])->assertSessionHas('success');

        $profile = TalentProfile::visibleToEmployers()->sole();
        $this->assertSame($graduate->id, $profile->graduate_id);
        $this->assertTrue($profile->show_cgpa);
        $this->assertNotNull($profile->listed_at);

        $consent = TalentConsent::sole();
        $this->assertSame(TalentConsent::OPTED_IN, $consent->action);
        $this->assertSame($user->id, $consent->user_id);
        $this->assertContains('CGPA', $consent->fields);
        $this->assertContains('about me', $consent->fields);
        $this->assertSame(TalentProfile::NOTICE_VERSION, $consent->notice_version);
        $this->assertNotEmpty($consent->ip_address);

        $this->actingAs($user)->get(route('graduate.talent'))->assertSee(__('On: approved employers can find you'));
    }

    public function test_only_a_credential_issued_by_the_ministry_can_be_listed(): void
    {
        [$user] = $this->graduateWithCredential(Graduate::STATUS_VP_APPROVED);

        $this->actingAs($user)->get(route('graduate.talent'))
            ->assertSee(__('You can turn this on once the Ministry has issued your credential. Employers only see verified credentials.'));
        $this->turnOn($user)->assertForbidden();

        $this->assertSame(0, TalentProfile::where('is_listed', true)->count());
        $this->assertSame(0, TalentConsent::count());
    }

    public function test_changing_what_is_shown_is_recorded_only_while_listed(): void
    {
        [$user] = $this->graduateWithCredential();

        // While off, saving choices shares nothing, so nothing needs consent
        $this->actingAs($user)->post(route('graduate.talent.update'), ['action' => 'save', 'show_cgpa' => '1']);
        $this->assertSame(0, TalentConsent::count());

        $this->turnOn($user);
        $this->actingAs($user)->post(route('graduate.talent.update'), ['action' => 'save', 'show_cgpa' => '0']);

        $this->assertSame([TalentConsent::OPTED_IN, TalentConsent::UPDATED], TalentConsent::orderBy('id')->pluck('action')->all());
        $this->assertNotContains('CGPA', TalentConsent::latest('id')->first()->fields);
        $this->assertFalse(TalentProfile::sole()->show_cgpa);
    }

    public function test_turning_off_hides_the_graduate_at_once_and_is_recorded(): void
    {
        [$user] = $this->graduateWithCredential();
        $this->turnOn($user);

        $this->actingAs($user)->post(route('graduate.talent.update'), ['action' => 'off'])->assertSessionHas('success');

        $this->assertSame(0, TalentProfile::visibleToEmployers()->count());
        $this->assertSame(TalentConsent::OPTED_OUT, TalentConsent::latest('id')->first()->action);
        $this->assertSame([], TalentConsent::latest('id')->first()->fields);
    }

    public function test_a_revoked_credential_disappears_from_employers(): void
    {
        [$user, $graduate] = $this->graduateWithCredential();
        $this->turnOn($user);

        $graduate->update(['status' => Graduate::STATUS_REVOKED]);

        $this->assertSame(0, TalentProfile::visibleToEmployers()->count());
    }

    public function test_the_consent_record_cannot_be_changed_or_deleted(): void
    {
        [$user] = $this->graduateWithCredential();
        $this->turnOn($user);
        $consent = TalentConsent::sole();

        $consent->action = TalentConsent::OPTED_OUT;
        $this->assertFalse($consent->save());
        $this->assertFalse($consent->delete());
        $this->assertSame(TalentConsent::OPTED_IN, TalentConsent::sole()->action);
    }

    public function test_only_graduates_use_the_switch(): void
    {
        $aau = $this->makeInstitution('AAU');
        foreach (['employer', 'hei-registrar', 'ministry-admin'] as $role) {
            $this->actingAs($this->makeUser($role, $aau))->get(route('graduate.talent'))->assertForbidden();
        }

        // A graduate without a linked record sees an explanation, not a switch
        $this->actingAs($this->makeUser('graduate'))->get(route('graduate.talent'))->assertOk()
            ->assertSee(__('This is available once your graduate record is linked to your account.'));
    }
}
