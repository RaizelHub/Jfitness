<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Membership\SavePromotionRequest;
use App\Models\Promotion;
use App\Models\RateCategory;
use App\Models\ServiceOffering;
use App\Services\AdminAudit;
use App\Services\CatalogMoney;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PromotionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/promotions/index', [
            'promotions' => Promotion::query()->withCount('offerings')->latest()->paginate(15),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(Promotion $promotion): Response
    {
        return $this->form($promotion->load('offerings:id,name'));
    }

    public function store(SavePromotionRequest $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(SavePromotionRequest $request, Promotion $promotion): RedirectResponse
    {
        return $this->save($request, $promotion);
    }

    private function form(?Promotion $promotion): Response
    {
        return Inertia::render('admin/promotions/form', [
            'promotion' => $promotion,
            'offerings' => ServiceOffering::query()->gymAccess()->orderBy('name')->get(['id', 'name', 'type', 'archived_at']),
            'categories' => RateCategory::query()->orderBy('name')->get(['id', 'name', 'active']),
        ]);
    }

    private function save(SavePromotionRequest $request, ?Promotion $promotion): RedirectResponse
    {
        $discount = CatalogMoney::minorUnits((string) $request->validated('amount'));
        $ids = $request->validated('offering_ids');
        $kind = $request->validated('discount_type');

        if ($discount < 1 || ($kind === 'percentage' && $discount > 10000)) {
            throw ValidationException::withMessages(['amount' => 'Enter a positive discount. A percentage cannot exceed 100%.']);
        }

        DB::transaction(function () use ($request, $promotion, $discount, $ids, $kind): void {
            $offerings = ServiceOffering::query()->gymAccess()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            if ($kind === 'fixed' && $offerings->contains(fn (ServiceOffering $offering) => $offering->base_price_cents < $discount)) {
                throw ValidationException::withMessages(['amount' => 'The discount must be at or below every selected offering’s base price.']);
            }

            $record = $promotion === null ? new Promotion : Promotion::query()->lockForUpdate()->findOrFail($promotion->id);
            $before = $record->exists ? $record->only(['discount_type', 'discount_value', 'active', 'starts_on', 'ends_on', 'rate_category_id']) : null;
            $record->fill([...$request->safe()->except(['amount', 'offering_ids']), 'discount_value' => $discount])->save();
            $record->offerings()->sync($ids);
            AdminAudit::record($request->user(), $record, 'saved', ['before' => $before, 'offering_ids' => $ids, 'discount_value' => $discount]);
        }, attempts: 3);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Promotion saved.']);

        return to_route('admin.promotions.index');
    }
}
