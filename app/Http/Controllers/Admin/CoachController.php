<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CoachProfile;
use App\Models\ScheduledSession;
use App\Models\TrainingService;
use App\Services\AdminAudit;
use App\Services\TrainingSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class CoachController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/training/coaches', [
            'coaches' => CoachProfile::query()->with('services')->orderBy('name')->paginate(15)
                ->through(fn (CoachProfile $coach) => [...$coach->toArray(), 'has_photo' => $coach->photo_path !== null]),
        ]);
    }

    public function create(): Response
    {
        return $this->form(null);
    }

    public function edit(CoachProfile $coach): Response
    {
        return $this->form($coach);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, CoachProfile $coach): RedirectResponse
    {
        return $this->save($request, $coach);
    }

    public function services(): Response
    {
        return Inertia::render('admin/training/services', ['services' => TrainingService::query()->orderBy('name')->paginate(15)]);
    }

    public function saveService(Request $request, ?TrainingService $service = null): RedirectResponse
    {
        $name = Rule::unique(TrainingService::class);
        if ($service !== null) {
            $name->ignore($service);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', $name],
            'kind' => $service === null ? ['required', Rule::in(['group', 'personal'])] : ['prohibited'],
            'active' => ['required', 'boolean'],
        ]);
        ($service ?? new TrainingService)->fill($data)->save();

        return to_route('admin.training.services');
    }

    private function form(?CoachProfile $coach): Response
    {
        return Inertia::render('admin/training/coach-form', [
            'coach' => $coach === null ? null : [
                ...$coach->load('services:id,name')->toArray(),
                'has_photo' => $coach->photo_path !== null,
            ],
            'services' => TrainingService::query()->orderBy('name')->get(['id', 'name', 'active']),
        ]);
    }

    private function save(Request $request, ?CoachProfile $coach): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'biography' => ['nullable', 'string', 'max:4000'],
            'specializations' => ['nullable', 'string', 'max:1500'],
            'qualifications' => ['nullable', 'string', 'max:1500'],
            'active' => ['required', 'boolean'],
            'photo' => ['nullable', 'file', 'mimes:jpeg,jpg,png,webp', 'max:4096', 'dimensions:max_width=4000,max_height=4000'],
            'remove_photo' => ['nullable', 'boolean'],
            'service_ids' => ['nullable', 'array', 'max:100'],
            'service_ids.*' => ['required', 'integer', 'distinct', 'exists:training_services,id'],
            'availability' => ['nullable', 'array', 'list', 'max:35'],
            'availability.*' => ['array:day,opens,closes'],
            'availability.*.day' => ['required', 'integer', 'between:1,7'],
            'availability.*.opens' => ['required', 'date_format:H:i'],
            'availability.*.closes' => ['required', 'regex:/\A(?:(?:[01][0-9]|2[0-3]):[0-5][0-9]|24:00)\z/'],
        ]);
        $windows = array_values(array_map(fn (array $window) => [
            'day' => (int) $window['day'],
            'opens' => (string) $window['opens'],
            'closes' => (string) $window['closes'],
        ], $data['availability'] ?? []));
        $photo = $request->file('photo');
        foreach ($windows as $index => $window) {
            if ($window['opens'] >= $window['closes']) {
                throw ValidationException::withMessages(["availability.$index.closes" => 'The end time must be after the start time.']);
            }
        }
        $path = $photo instanceof UploadedFile ? $photo->store('coach-photos', 'local') : null;
        if ($path === false) {
            throw ValidationException::withMessages(['photo' => 'The photo could not be saved.']);
        }
        try {
            $previous = DB::transaction(function () use ($request, $coach, $data, $windows, $path): ?string {
                $record = $coach === null ? new CoachProfile : CoachProfile::query()->lockForUpdate()->findOrFail($coach->id);
                $old = $record->photo_path;
                $services = array_map('intval', $data['service_ids'] ?? []);
                if ($record->exists && $data['active']) {
                    $upcoming = ScheduledSession::query()->where('coach_profile_id', $record->id)
                        ->whereNull('cancelled_at')->where('starts_at', '>', now())->where('open', true)->get();
                    foreach ($upcoming as $session) {
                        if (! in_array($session->training_service_id, $services, true)
                            || ! TrainingSchedule::covers($windows, $session->starts_at, $session->ends_at)) {
                            throw ValidationException::withMessages(['availability' => 'Close or reschedule the affected sessions before changing the coach’s availability or services.']);
                        }
                    }
                }
                $record->fill([
                    ...collect($data)->only(['name', 'biography', 'specializations', 'qualifications', 'active'])->all(),
                    'availability' => $windows,
                    'photo_path' => $path ?? (! empty($data['remove_photo']) ? null : $old),
                ])->save();
                $record->services()->sync($services);
                AdminAudit::record($request->user(), $record, $coach === null ? 'created' : 'updated');

                return $record->photo_path !== $old ? $old : null;
            }, attempts: 3);
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }

        if ($previous !== null) {
            Storage::disk('local')->delete($previous);
        }

        return to_route('admin.training.coaches.index');
    }
}
