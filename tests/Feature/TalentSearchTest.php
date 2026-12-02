<?php

namespace Tests\Feature;

use App\Models\Graduate;
use App\Models\HigherEducationInstitution;
use App\Models\TalentProfile;
use App\Models\TalentRequest;
use App\Models\User;
use App\Services\Chatbot\GroqClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\Concerns\CreatesNacvsData;
use Tests\TestCase;

/**
 * "Find verified graduates" for premium employers: only graduates who chose to be listed,
 * no names or contact details until the graduate accepts a request, and an AI helper that
 * only builds filters. The AI is replaced by a stand-in here, never called.
 */
class TalentSearchTest extends TestCase
{
    use RefreshDatabase, CreatesNacvsData;

    private array $sentToAi = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        $this->seedPlans();
        Mail::fake();
        $this->aiAnswers(null);
    }

    private function aiAnswers(?string $text): void
    {
        $this->sentToAi = [];
        $ai = Mockery::mock(GroqClient::class);
        $ai->shouldReceive('isAvailable')->andReturn($text !== null);
        $ai->shouldReceive('chat')->andReturnUsing(function (array $messages) use ($text) {
            $this->sentToAi[] = $messages;

            return ['text' => $text, 'tokens' => 50, 'truncated' => false];
        });
        $this->app->instance(GroqClient::class, $ai);
    }

    private function premiumEmployer(string $plan = 'premium'): User
    {
        $employer = $this->makeUser('employer');
        $this->makeSubscription($employer, ['plan_type' => $plan]);

        return $employer;
    }

    private function university(string $short): HigherEducationInstitution
    {
        return HigherEducationInstitution::where('short_name', $short)->first() ?? $this->makeInstitution($short);
    }

    private function listedGraduate(string $short, array $graduate = [], array $profile = []): TalentProfile
    {
        $user = $this->makeUser('graduate');
        $record = $this->makeGraduate($this->university($short), array_merge([
            'user_id' => $user->id, 'status' => Graduate::STATUS_MOE_APPROVED,
            'first_name' => 'Hidden', 'last_name' => 'Person'.$user->id, 'email' => "grad{$user->id}@example.com",
            'program_name' => 'Software Engineering', 'graduation_year' => 2025, 'cgpa' => 3.8,
        ], $graduate));

        return TalentProfile::create(array_merge([
            'graduate_id' => $record->id, 'user_id' => $user->id, 'is_listed' => true, 'show_cgpa' => true, 'listed_at' => now(),
        ], $profile));
    }

    public function test_plans_without_the_feature_see_an_upgrade_page(): void
    {
        $profile = $this->listedGraduate('AAU');
        $basic = $this->premiumEmployer('basic');

        $this->actingAs($basic)->get(route('employer.talent.index'))->assertOk()
            ->assertSee(__('See the plans'))->assertDontSee('Software Engineering');
        $this->actingAs($basic)->get(route('employer.talent.show', $profile->id))->assertForbidden();
    }

    public function test_only_listed_verified_graduates_appear_without_names(): void
    {
        $listed = $this->listedGraduate('AAU');
        $this->listedGraduate('AAU', ['program_name' => 'Hidden Program A'], ['is_listed' => false]);
        $this->listedGraduate('AAU', ['program_name' => 'Hidden Program B', 'status' => Graduate::STATUS_VP_APPROVED]);

        $page = $this->actingAs($this->premiumEmployer())->get(route('employer.talent.index'))->assertOk();

        $page->assertSee(route('employer.talent.show', $listed->id))
            ->assertDontSee('Hidden Program A')->assertDontSee('Hidden Program B')
            ->assertDontSee($listed->graduate->full_name)->assertDontSee($listed->graduate->email);
    }

    public function test_the_filters_narrow_the_results(): void
    {
        $aauSoftware = $this->listedGraduate('AAU');
        $juCivil = $this->listedGraduate('JU', ['program_name' => 'Civil Engineering', 'graduation_year' => 2022, 'cgpa' => 3.1]);
        $hiddenCgpa = $this->listedGraduate('AAU', ['cgpa' => 3.95], ['show_cgpa' => false]);
        $employer = $this->premiumEmployer();
        $link = fn (TalentProfile $p) => route('employer.talent.show', $p->id);

        $this->actingAs($employer)->get(route('employer.talent.index', ['universities' => [$this->university('JU')->id]]))
            ->assertSee($link($juCivil))->assertDontSee($link($aauSoftware));

        $this->actingAs($employer)->get(route('employer.talent.index', ['q' => 'Civil']))
            ->assertSee($link($juCivil))->assertDontSee($link($aauSoftware));

        $this->actingAs($employer)->get(route('employer.talent.index', ['year_from' => 2024]))
            ->assertSee($link($aauSoftware))->assertDontSee($link($juCivil));

        // Only graduates who chose to show their CGPA can match a CGPA filter
        $this->actingAs($employer)->get(route('employer.talent.index', ['min_cgpa' => 3.5]))
            ->assertSee($link($aauSoftware))->assertDontSee($link($juCivil))->assertDontSee($link($hiddenCgpa));
    }

    public function test_viewing_a_profile_is_counted_for_the_graduate(): void
    {
        $profile = $this->listedGraduate('AAU');
        $employer = $this->premiumEmployer();

        $this->actingAs($employer)->get(route('employer.talent.show', $profile->id))->assertOk()
            ->assertDontSee($profile->graduate->full_name);
        $this->actingAs($employer)->get(route('employer.talent.show', $profile->id));   // same day: counted once

        $this->actingAs($profile->user)->get(route('graduate.talent'))
            ->assertSee(trans_choice(':count employer viewed your profile in the last 30 days|:count employers viewed your profile in the last 30 days', 1, ['count' => 1]));
    }

    public function test_contact_details_are_shared_only_when_the_graduate_accepts(): void
    {
        $profile = $this->listedGraduate('AAU', ['phone' => '+251911000111']);
        $employer = $this->premiumEmployer();
        $message = 'We are hiring a junior developer in Addis Ababa. Would you like to talk?';

        $this->actingAs($employer)->post(route('employer.talent.contact', $profile->id), ['message' => $message])->assertSessionHas('success');
        $request = TalentRequest::sole();

        $this->actingAs($employer)->get(route('employer.talent.requests'))
            ->assertDontSee($profile->graduate->full_name)->assertDontSee('+251911000111');

        $this->actingAs($profile->user)->get(route('graduate.talent'))->assertSee($message);
        $this->actingAs($profile->user)->post(route('graduate.talent.respond', $request), ['answer' => 'accept'])->assertSessionHas('success');

        $this->actingAs($employer)->get(route('employer.talent.requests'))
            ->assertSee($profile->graduate->full_name)->assertSee($profile->user->email)->assertSee('+251911000111');
    }

    public function test_a_declined_request_shares_nothing(): void
    {
        $profile = $this->listedGraduate('AAU');
        $employer = $this->premiumEmployer();
        $this->actingAs($employer)->post(route('employer.talent.contact', $profile->id), ['message' => 'We are hiring a junior developer, would you like to talk?']);

        $this->actingAs($profile->user)->post(route('graduate.talent.respond', TalentRequest::sole()), ['answer' => 'decline']);

        $this->assertSame(TalentRequest::DECLINED, TalentRequest::sole()->status);
        $this->actingAs($employer)->get(route('employer.talent.requests'))->assertDontSee($profile->graduate->full_name);
    }

    public function test_one_request_per_graduate_and_only_the_graduate_answers(): void
    {
        $profile = $this->listedGraduate('AAU');
        $other = $this->listedGraduate('AAU');
        $employer = $this->premiumEmployer();
        $message = ['message' => 'We are hiring a junior developer, would you like to talk?'];

        $this->actingAs($employer)->post(route('employer.talent.contact', $profile->id), $message);
        $this->actingAs($employer)->post(route('employer.talent.contact', $profile->id), $message)->assertSessionHas('error');
        $this->assertSame(1, TalentRequest::count());

        // Another graduate cannot answer for this one
        $this->actingAs($other->user)->post(route('graduate.talent.respond', TalentRequest::sole()), ['answer' => 'accept'])->assertNotFound();
        $this->assertSame(TalentRequest::PENDING, TalentRequest::sole()->status);
    }

    public function test_a_graduate_who_turns_it_off_cannot_be_opened_or_contacted(): void
    {
        $profile = $this->listedGraduate('AAU');
        $employer = $this->premiumEmployer();
        $profile->update(['is_listed' => false]);

        $this->actingAs($employer)->get(route('employer.talent.show', $profile->id))->assertNotFound();
        $this->actingAs($employer)->post(route('employer.talent.contact', $profile->id), ['message' => 'We are hiring a junior developer, would you like to talk?'])->assertNotFound();
        $this->assertSame(0, TalentRequest::count());
    }

    public function test_the_ai_helper_fills_in_filters_from_allowed_values_only(): void
    {
        $this->listedGraduate('AAU');
        $this->listedGraduate('JU');
        $aau = $this->university('AAU');
        $this->aiAnswers('{"universities": ["Test University AAU", "Harvard"], "q": "Software", "degree": "PhD", "year_from": 2024, "year_to": null, "min_cgpa": 3.5}');

        $response = $this->actingAs($this->premiumEmployer())->post(route('employer.talent.ask'), [
            'description' => 'Software engineers from AAU, graduated 2024 or later, CGPA above 3.5',
        ]);

        $response->assertRedirect(route('employer.talent.index', [
            'universities' => [$aau->id], 'q' => 'Software', 'year_from' => 2024, 'min_cgpa' => 3.5,
        ]));
    }

    public function test_the_ai_never_receives_graduate_data(): void
    {
        $profile = $this->listedGraduate('AAU', ['about' => 'x'], ['about' => 'Secret about text']);
        $this->aiAnswers('{"universities": [], "q": "", "degree": "", "year_from": null, "year_to": null, "min_cgpa": null}');

        $this->actingAs($this->premiumEmployer())->post(route('employer.talent.ask'), ['description' => 'Any software graduate']);

        $sent = json_encode($this->sentToAi);
        $this->assertNotEmpty($this->sentToAi);
        foreach ([$profile->graduate->full_name, $profile->graduate->email, 'Secret about text', '3.8'] as $private) {
            $this->assertStringNotContainsString($private, $sent);
        }
    }

    public function test_without_the_ai_the_filters_still_work(): void
    {
        $this->listedGraduate('AAU');

        $this->actingAs($this->premiumEmployer())->get(route('employer.talent.index'))
            ->assertSee(__('The search helper is not available right now. Use the filters below.'));
        $this->actingAs($this->premiumEmployer())->post(route('employer.talent.ask'), ['description' => 'Any software graduate'])
            ->assertSessionHas('error');
    }
}
