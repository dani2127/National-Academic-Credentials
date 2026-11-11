<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\EmployerProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Employer → Organisation: the organisation behind the account and where it stands with
 * the Ministry. Accounts without an approved organisation can do nothing else until it is
 * approved (EnsureEmployerApproved), so this page asks for the documents.
 */
class OrganisationController extends Controller
{
    public function show(): View
    {
        $profile = auth()->user()->employerProfile;

        return view('employer.organisation', compact('profile'));
    }

    /** First submission, or a new one after a rejection. */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->employerProfile && $user->employerProfile->status !== EmployerProfile::STATUS_REJECTED) {
            return redirect()->route('employer.organisation');
        }

        $data = $request->validate(EmployerProfile::rules(), EmployerProfile::messages());

        $user->employerProfile()->updateOrCreate(['user_id' => $user->id], EmployerProfile::attributesFrom($data, $data['license']));

        activity('user')->causedBy($user)->performedOn($user)->log('Employer organisation submitted for approval');

        return redirect()->route('employer.organisation')
            ->with('success', __('Thank you. The Ministry of Education will check your documents and email you once your account is approved.'));
    }
}
