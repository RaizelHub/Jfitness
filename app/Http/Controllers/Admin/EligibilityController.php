<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Member;
use App\Models\MemberRateVerification;
use App\Models\RateCategory;
use App\Services\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class EligibilityController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate(['status' => ['nullable', Rule::in(['pending', 'approved', 'rejected', 'all'])]]);
        $status = $data['status'] ?? 'pending';

        return Inertia::render('admin/eligibility/index', [
            'reviews' => MemberRateVerification::query()->with(['member.user:id,name', 'category:id,name'])
                ->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->latest()->paginate(15)->withQueryString(),
            'status' => $status,
        ]);
    }

    public function show(MemberRateVerification $verification): Response
    {
        return Inertia::render('admin/eligibility/show', [
            'review' => $verification->load(['member.user:id,name', 'category', 'reviewer:id,name']),
        ]);
    }

    public function update(Request $request, MemberRateVerification $verification): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['nullable', 'required_if:decision,rejected', 'string', 'max:500'],
            'identification_checked' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $verification, $data): void {
            $member = Member::query()->lockForUpdate()->findOrFail($verification->member_id);
            $category = RateCategory::query()->lockForUpdate()->findOrFail($verification->rate_category_id);
            $record = MemberRateVerification::query()->lockForUpdate()->findOrFail($verification->id);

            abort_if($member->archived_at !== null, 403);

            if ($record->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'This request has already been reviewed.']);
            }

            $approved = $data['decision'] === 'approved';
            $checked = $approved && (bool) ($data['identification_checked'] ?? false);

            if ($approved && ! $category->active) {
                throw ValidationException::withMessages(['decision' => 'Enable this rate category before approving a request.']);
            }

            if ($approved && $category->requires_identification && ! $checked) {
                throw ValidationException::withMessages(['identification_checked' => 'Confirm that you reviewed the required identification.']);
            }

            $record->forceFill([
                'status' => $data['decision'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'rejection_reason' => $approved ? null : $data['reason'],
                'identification_checked' => $checked,
            ])->save();

            AdminAudit::record($request->user(), $record, 'eligibility_'.$record->status, $record->only(['rate_category_id', 'identification_checked', 'rejection_reason']));
        }, attempts: 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Eligibility review recorded.']);

        return to_route('admin.eligibility.show', $verification);
    }
}
