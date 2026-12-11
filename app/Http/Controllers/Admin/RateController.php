<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberRateVerification;
use App\Models\RateCategory;
use App\Services\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RateController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/rates/index', [
            'categories' => RateCategory::query()->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/rates/form', ['category' => null]);
    }

    public function edit(RateCategory $rate): Response
    {
        return Inertia::render('admin/rates/form', ['category' => $rate]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, RateCategory $rate): RedirectResponse
    {
        return $this->save($request, $rate);
    }

    private function save(Request $request, ?RateCategory $rate): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('rate_categories')->ignore($rate?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'requires_identification' => ['required', 'boolean'],
            'active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $rate, $data): void {
            $category = $rate === null ? new RateCategory : RateCategory::query()->lockForUpdate()->findOrFail($rate->id);
            $before = $category->exists ? $category->only(array_keys($data)) : null;
            $category->fill($data)->save();

            if ($category->wasChanged('requires_identification') && $category->requires_identification) {
                MemberRateVerification::query()->where('rate_category_id', $category->id)
                    ->where('status', 'approved')->where('identification_checked', false)
                    ->update(['status' => 'pending', 'reviewed_by' => null, 'reviewed_at' => null]);
            }

            AdminAudit::record($request->user(), $category, 'saved', ['before' => $before, 'after' => $data]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Rate category saved.']);

        return to_route('admin.rates.index');
    }
}
