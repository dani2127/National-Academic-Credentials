<?php

namespace App\Http\Controllers\Graduate;

use App\Http\Controllers\Controller;
use App\Models\Graduate;
use App\Models\TalentConsent;
use App\Models\TalentProfile;
use App\Models\TalentRequest;
use App\Models\TalentView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Let employers find me": the graduate's own switch for being listed for premium employers.
 *
 * Personal Data Protection Proclamation No. 1321/2024:
 * - consent is an active choice (Art. 8(2)): off by default, turned on only with "I agree";
 * - it can be withdrawn at any time (Art. 8(3)): "Turn off" hides the profile at once;
 * - nothing else depends on it (Art. 8(4)): certificates and verification work either way;
 * - NACVS can prove it (Art. 8(5)): every change is written to talent_consents.
 */
class TalentProfileController extends Controller
{
    public function show(): View
    {
        $graduate = $this->myGraduate();
        $profile = $graduate ? TalentProfile::firstOrNew(['graduate_id' => $graduate->id], ['user_id' => auth()->id()]) : null;

        $requests = $profile?->exists
            ? TalentRequest::where('talent_profile_id', $profile->id)->with('employer.employerProfile')
                ->orderByRaw("case when status = 'pending' then 0 else 1 end")->latest()->get()
            : collect();

        return view('graduate.talent', [
            'graduate' => $graduate,
            'profile' => $profile,
            'eligible' => $this->eligible($graduate),
            'requests' => $requests,
            // How many different employers opened the profile in the last 30 days
            'viewers' => $profile?->exists
                ? TalentView::where('talent_profile_id', $profile->id)->where('viewed_on', '>=', now()->subDays(30)->toDateString())->distinct()->count('employer_id')
                : 0,
        ]);
    }

    /**
     * Accept or decline an employer's request. Accepting shows the employer your name and
     * contact details; declining shows them nothing.
     */
    public function respond(Request $request, TalentRequest $talentRequest): RedirectResponse
    {
        abort_unless($talentRequest->profile?->user_id === $request->user()->id, 404);
        abort_unless($talentRequest->status === TalentRequest::PENDING, 404);
        $data = $request->validate(['answer' => ['required', Rule::in(['accept', 'decline'])]]);

        $accepted = $data['answer'] === 'accept';
        $talentRequest->update([
            'status' => $accepted ? TalentRequest::ACCEPTED : TalentRequest::DECLINED,
            'responded_at' => now(),
        ]);

        activity('talent')->causedBy($request->user())->performedOn($talentRequest)
            ->log($accepted ? 'Graduate shared contact details with an employer' : 'Graduate declined an employer request');

        if ($accepted) {
            rescue(fn () => Mail::raw(
                __('A graduate accepted your request on NACVS. Their name and contact details are under "My requests": :url', ['url' => route('employer.talent.requests')]),
                fn ($message) => $message->to($talentRequest->employer->email)->subject(__('NACVS: a graduate accepted your request'))
            ), report: true);
        }

        return back()->with('success', $accepted
            ? __('The employer can now see your name, email and phone number.')
            : __('Declined. The employer sees nothing about who you are.'));
    }

    public function update(Request $request): RedirectResponse
    {
        $graduate = $this->myGraduate();
        abort_unless($graduate, 404);

        $data = $request->validate([
            'action' => ['required', Rule::in(['on', 'save', 'off'])],
            'show_cgpa' => ['nullable', 'boolean'],
            'about' => ['nullable', 'string', 'max:280'],
            // Turning on needs the graduate to tick "I agree" themselves
            'agree' => [Rule::requiredIf($request->input('action') === 'on'), 'accepted_if:action,on'],
        ], [
            'agree.required' => __('Tick "I agree" to turn this on.'),
            'agree.accepted_if' => __('Tick "I agree" to turn this on.'),
        ]);

        $profile = TalentProfile::firstOrNew(['graduate_id' => $graduate->id]);
        $profile->user_id = $request->user()->id;

        if ($data['action'] === 'off') {
            if (! $profile->exists || ! $profile->is_listed) {
                return back();
            }
            $profile->update(['is_listed' => false]);
            $this->record($request, $profile, TalentConsent::OPTED_OUT);

            return back()->with('success', __('You are no longer shown to employers. They cannot find you from now on.'));
        }

        $profile->fill([
            'show_cgpa' => (bool) ($data['show_cgpa'] ?? false),
            'about' => filled($data['about'] ?? null) ? trim($data['about']) : null,
        ]);

        if ($data['action'] === 'on') {
            abort_unless($this->eligible($graduate), 403, __('This becomes available once the Ministry has issued your credential.'));
            $wasListed = $profile->is_listed;
            $profile->fill(['is_listed' => true, 'listed_at' => $wasListed ? $profile->listed_at : now()])->save();
            $this->record($request, $profile, $wasListed ? TalentConsent::UPDATED : TalentConsent::OPTED_IN);

            return back()->with('success', __('You can now be found by approved employers. You can turn this off at any time.'));
        }

        // "save": only changes what is shown; recorded when the profile is visible
        $profile->save();
        if ($profile->is_listed) {
            $this->record($request, $profile, TalentConsent::UPDATED);
        }

        return back()->with('success', __('Your choices are saved.'));
    }

    private function record(Request $request, TalentProfile $profile, string $action): void
    {
        TalentConsent::create([
            'user_id' => $profile->user_id,
            'graduate_id' => $profile->graduate_id,
            'action' => $action,
            'fields' => $action === TalentConsent::OPTED_OUT ? [] : $profile->sharedFields(),
            'notice_version' => TalentProfile::NOTICE_VERSION,
            'ip_address' => $request->ip(),
        ]);
    }

    /** Only a credential the Ministry has issued can be shown: employers see verified data only. */
    private function eligible(?Graduate $graduate): bool
    {
        return $graduate?->status === Graduate::STATUS_MOE_APPROVED;
    }

    private function myGraduate(): ?Graduate
    {
        return Graduate::with('institution')->where('user_id', auth()->id())->latest()->first();
    }
}
