<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Services\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/payment-methods/index', [
            'methods' => PaymentMethod::query()->orderBy('name')->get(),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(PaymentMethod $paymentMethod): Response
    {
        return $this->form($paymentMethod);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        return $this->save($request, $paymentMethod);
    }

    private function form(?PaymentMethod $method): Response
    {
        return Inertia::render('admin/payment-methods/form', [
            'method' => $method,
            'channels' => PaymentMethod::CHANNELS,
            'hasPayments' => $method !== null && Payment::query()->where('payment_method_id', $method->id)->exists(),
        ]);
    }

    private function save(Request $request, ?PaymentMethod $method): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'channel' => ['required', Rule::in($method ? [$method->channel] : array_keys(PaymentMethod::CHANNELS)), Rule::unique('payment_methods')->ignore($method?->id)],
            'instructions' => ['nullable', 'string', 'max:2000'],
            'active' => ['required', 'boolean'],
            'requires_reference' => ['required', 'boolean'],
            'requires_evidence' => ['required', 'boolean'],
            'unique_reference' => ['required', 'boolean'],
        ]);

        if ($data['channel'] === 'cash' && ($data['requires_reference'] || $data['requires_evidence'] || $data['unique_reference'])) {
            throw ValidationException::withMessages(['channel' => 'Front-desk cash uses staff recording without reference or image requirements.']);
        }

        if ($data['unique_reference'] && ! $data['requires_reference']) {
            throw ValidationException::withMessages(['unique_reference' => 'Require a reference before enforcing reference uniqueness.']);
        }

        DB::transaction(function () use ($request, $method, $data): void {
            $record = $method === null ? new PaymentMethod : PaymentMethod::query()->lockForUpdate()->findOrFail($method->id);

            if ($record->exists && $record->unique_reference !== (bool) $data['unique_reference']
                && Payment::query()->where('payment_method_id', $record->id)->exists()) {
                throw ValidationException::withMessages(['unique_reference' => 'Reference uniqueness is fixed once the channel has payment records.']);
            }

            $record->fill($data)->save();
            AdminAudit::record($request->user(), $record, 'payment_method_saved', $record->only(['channel', 'active', 'requires_reference', 'requires_evidence', 'unique_reference']));
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment method saved.']);

        return to_route('admin.payment-methods.index');
    }
}
