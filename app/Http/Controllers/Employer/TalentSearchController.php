<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\TalentProfile;
use App\Models\TalentRequest;
use App\Models\TalentView;
use App\Services\Talent\TalentQueryInterpreter;
use App\Services\Talent\TalentSearch;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * "Find verified graduates" for employers on a plan that includes it (Premium, Enterprise).
 *
 * Only graduates who chose to be listed appear, without their name or contact details. The
 * employer sends a request; the graduate decides whether to share who they are. Every view
 * and request is recorded, with daily limits and no export.
 */
class TalentSearchController extends Controller
{
    private const SEARCHES_PER_DAY = 200;
    private const AI_PER_DAY = 30;
    private const REQUESTS_PER_DAY = 20;

    public function index(Request $request, TalentSearch $search, TalentQueryInterpreter $ai): View
    {
        $user = $request->user();
        if (! $user->canSearchTalent()) {
            return view('employer.talent.upgrade');
        }

        $filters = $search->filters($request);
        $limited = ! RateLimiter::attempt($this->key('search'), self::SEARCHES_PER_DAY, fn () => true, 86400);

        return view('employer.talent.index', [
            'filters' => $filters,
            'results' => $limited ? null : $search->search($filters),
            'limited' => $limited,
            'options' => $search->options(),
            'aiAvailable' => $ai->isAvailable(),
        ]);
    }

    /** The employer describes who they need; the AI fills in the filters, which they can change. */
    public function ask(Request $request, TalentSearch $search, TalentQueryInterpreter $ai): RedirectResponse
    {
        abort_unless($request->user()->canSearchTalent(), 403);
        $data = $request->validate(['description' => ['required', 'string', 'min:5', 'max:300']]);

        if (RateLimiter::tooManyAttempts($this->key('ai'), self::AI_PER_DAY)) {
            return back()->withInput()->with('error', __('You have used the search helper :count times today. Use the filters instead.', ['count' => self::AI_PER_DAY]));
        }
        RateLimiter::hit($this->key('ai'), 86400);

        $options = $search->options();
        $filters = $ai->interpret($data['description'], $options['universities'], $options['degrees']);

        if ($filters === null) {
            return back()->withInput()->with('error', __('The search helper could not understand that right now. Use the filters below.'));
        }

        return redirect()->route('employer.talent.index', array_filter($filters, fn ($v) => $v !== null && $v !== '' && $v !== []))
            ->with('ai_description', $data['description'])
            ->with('success', __('The filters below were filled in from your description. Check and change them as you like.'));
    }

    public function show(Request $request, int $profile): View
    {
        abort_unless($request->user()->canSearchTalent(), 403);
        $profile = TalentProfile::visibleToEmployers()->with('graduate.institution')->findOrFail($profile);

        TalentView::firstOrCreate([
            'talent_profile_id' => $profile->id,
            'employer_id' => $request->user()->id,
            'viewed_on' => now()->toDateString(),
        ]);

        return view('employer.talent.show', [
            'profile' => $profile,
            'existing' => TalentRequest::where('talent_profile_id', $profile->id)->where('employer_id', $request->user()->id)->first(),
        ]);
    }

    /** Ask to contact a graduate. They are told by email and decide. */
    public function contact(Request $request, int $profile): RedirectResponse
    {
        $employer = $request->user();
        abort_unless($employer->canSearchTalent(), 403);
        $profile = TalentProfile::visibleToEmployers()->with('user')->findOrFail($profile);

        $data = $request->validate(['message' => ['required', 'string', 'min:20', 'max:500']], [
            'message.min' => __('Tell the graduate in a few words about the job (at least 20 characters).'),
        ]);

        if (RateLimiter::tooManyAttempts($this->key('request'), self::REQUESTS_PER_DAY)) {
            return back()->with('error', __('You can send :count requests a day. Try again tomorrow.', ['count' => self::REQUESTS_PER_DAY]));
        }

        try {
            $talentRequest = TalentRequest::create([
                'talent_profile_id' => $profile->id,
                'employer_id' => $employer->id,
                'message' => trim($data['message']),
                'status' => TalentRequest::PENDING,
            ]);
        } catch (UniqueConstraintViolationException) {
            return back()->with('error', __('You have already sent this graduate a request.'));
        }
        RateLimiter::hit($this->key('request'), 86400);

        activity('talent')->causedBy($employer)->performedOn($talentRequest)->log('Contact request sent to a listed graduate');

        $organisation = $employer->employerProfile?->organization_name ?? $employer->name;
        rescue(fn () => Mail::raw(
            __(':organisation would like to contact you about a job through NACVS. Read their message and decide whether to share your name and contact details: :url', [
                'organisation' => $organisation, 'url' => route('graduate.talent'),
            ]),
            fn ($message) => $message->to($profile->user->email)->subject(__('NACVS: an employer would like to contact you'))
        ), report: true);

        return back()->with('success', __('Request sent. The graduate decides whether to share their contact details; you will see them under "My requests" if they accept.'));
    }

    public function requests(Request $request): View
    {
        abort_unless($request->user()->canSearchTalent(), 403);

        return view('employer.talent.requests', [
            'requests' => TalentRequest::where('employer_id', $request->user()->id)
                ->with('profile.graduate.institution', 'profile.user')
                ->latest()->paginate(20),
        ]);
    }

    private function key(string $what): string
    {
        return "talent-{$what}:".auth()->id();
    }
}
