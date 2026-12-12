<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Membership\SaveOfferingRequest;
use App\Models\RateCategory;
use App\Models\ServiceOffering;
use App\Services\AdminAudit;
use App\Services\CatalogMoney;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class OfferingController extends Controller
{
    public function index(Request $request): Response
    {
        $data = $request->validate(['type' => ['nullable', Rule::in(['membership', 'day_pass'])]]);

        return Inertia::render('admin/offerings/index', [
            'offerings' => ServiceOffering::query()->gymAccess()->when($data['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
                ->orderBy('name')->paginate(15)->withQueryString(),
            'type' => $data['type'] ?? '',
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/offerings/form', ['offering' => null]);
    }

    public function store(SaveOfferingRequest $request): RedirectResponse
    {
        $offering = DB::transaction(function () use ($request) {
            $offering = ServiceOffering::create($request->offeringAttributes());
            AdminAudit::record($request->user(), $offering, 'created', $offering->only(['name', 'type', 'base_price_cents', 'published']));

            return $offering;
        });

        return to_route('admin.offerings.show', $offering);
    }

    public function show(ServiceOffering $offering): Response
    {
        abort_if($offering->type === ServiceOffering::TRAINING_PACKAGE, 404);

        return Inertia::render('admin/offerings/show', [
            'offering' => $offering->load('rates.category:id,name,active'),
            'categories' => RateCategory::query()->where('active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function edit(ServiceOffering $offering): Response
    {
        abort_if($offering->type === ServiceOffering::TRAINING_PACKAGE, 404);
        abort_if($offering->archived_at !== null, 403);

        return Inertia::render('admin/offerings/form', ['offering' => $offering]);
    }

    public function update(SaveOfferingRequest $request, ServiceOffering $offering): RedirectResponse
    {
        DB::transaction(function () use ($request, $offering): void {
            $record = ServiceOffering::query()->gymAccess()->lockForUpdate()->findOrFail($offering->id);
            abort_if($record->archived_at !== null, 403);
            $before = $record->only(['name', 'base_price_cents', 'published']);
            $record->fill($request->offeringAttributes())->save();
            AdminAudit::record($request->user(), $record, 'updated', ['before' => $before, 'after' => $record->only(array_keys($before))]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Offering saved.']);

        return to_route('admin.offerings.show', $offering);
    }

    public function archive(Request $request, ServiceOffering $offering): RedirectResponse
    {
        DB::transaction(function () use ($request, $offering): void {
            $record = ServiceOffering::query()->gymAccess()->lockForUpdate()->findOrFail($offering->id);

            if ($record->archived_at === null) {
                $record->forceFill(['published' => false, 'archived_at' => now()])->save();
                AdminAudit::record($request->user(), $record, 'archived');
            }
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Offering archived.']);

        return to_route('admin.offerings.show', $offering);
    }

    public function saveRate(Request $request, ServiceOffering $offering): RedirectResponse
    {
        $data = $request->validate([
            'rate_category_id' => ['required', 'integer', Rule::exists('rate_categories', 'id')->where('active', true)],
            'price' => ['required', CatalogMoney::AMOUNT_RULE],
        ]);

        DB::transaction(function () use ($request, $offering, $data): void {
            $record = ServiceOffering::query()->gymAccess()->lockForUpdate()->findOrFail($offering->id);
            abort_if($record->archived_at !== null, 403);
            $identity = ['rate_category_id' => $data['rate_category_id']];
            $old = $record->rates()->where($identity)->first()?->price_cents;
            $new = CatalogMoney::minorUnits((string) $data['price']);
            $record->rates()->updateOrCreate($identity, ['price_cents' => $new]);
            AdminAudit::record($request->user(), $record, 'rate_saved', [...$identity, 'previous_cents' => $old, 'price_cents' => $new]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Offering rate saved.']);

        return to_route('admin.offerings.show', $offering);
    }

    public function removeRate(Request $request, ServiceOffering $offering, RateCategory $category): RedirectResponse
    {
        DB::transaction(function () use ($request, $offering, $category): void {
            $record = ServiceOffering::query()->gymAccess()->lockForUpdate()->findOrFail($offering->id);
            abort_if($record->archived_at !== null, 403);
            $rate = $record->rates()->where('rate_category_id', $category->id)->firstOrFail();
            $rate->delete();
            AdminAudit::record($request->user(), $record, 'rate_removed', ['rate_category_id' => $category->id, 'previous_cents' => $rate->price_cents]);
        });

        return to_route('admin.offerings.show', $offering);
    }
}
