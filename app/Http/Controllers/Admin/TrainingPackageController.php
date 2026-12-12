<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PrepaidPackage;
use App\Models\ServiceOffering;
use App\Models\TrainingService;
use App\Services\AdminAudit;
use App\Services\CatalogMoney;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TrainingPackageController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/training/packages', [
            'packages' => PrepaidPackage::query()->with(['offering', 'services:id,name'])->latest('id')->paginate(15),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(PrepaidPackage $package): Response
    {
        return $this->form($package);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, PrepaidPackage $package): RedirectResponse
    {
        return $this->save($request, $package);
    }

    private function form(?PrepaidPackage $package): Response
    {
        return Inertia::render('admin/training/package-form', [
            'package' => $package?->load(['offering', 'services:id,name']),
            'services' => TrainingService::query()->orderBy('name')->get(['id', 'name', 'active', 'kind']),
        ]);
    }

    private function save(Request $request, ?PrepaidPackage $package): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'benefits' => ['nullable', 'string', 'max:4000'],
            'price' => ['required', CatalogMoney::AMOUNT_RULE],
            'credits' => ['required', 'integer', 'between:1,65535'],
            'duration' => ['required', 'integer', 'between:1,65535'],
            'duration_unit' => ['required', Rule::in(['hours', 'days', 'weeks', 'months'])],
            'published' => ['required', 'boolean'],
            'service_ids' => ['required', 'array', 'min:1', 'max:100'],
            'service_ids.*' => ['required', 'integer', 'distinct', 'exists:training_services,id'],
        ]);

        DB::transaction(function () use ($request, $package, $data): void {
            $offering = $package === null ? new ServiceOffering : ServiceOffering::query()->lockForUpdate()->findOrFail($package->service_offering_id);
            $offering->fill([
                ...collect($data)->only(['name', 'benefits', 'duration', 'duration_unit', 'published'])->all(),
                'type' => ServiceOffering::TRAINING_PACKAGE,
                'base_price_cents' => CatalogMoney::minorUnits((string) $data['price']),
                'entry_privileges' => '',
            ])->save();

            $record = $package ?? new PrepaidPackage;
            $record->fill(['service_offering_id' => $offering->id, 'credits' => $data['credits']])->save();
            $record->services()->sync($data['service_ids']);
            AdminAudit::record($request->user(), $record, $package === null ? 'created' : 'updated');
        }, attempts: 3);

        return to_route('admin.training.packages.index');
    }
}
