<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GymVisit;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VisitController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'method' => ['nullable', 'in:qr,member_number'],
        ]);

        $visits = GymVisit::query()->with(['member.user:id,name', 'administrator:id,name'])
            ->when($filters['date'] ?? null, fn ($query, $date) => $query->where('business_date', $date))
            ->when($filters['method'] ?? null, fn ($query, $method) => $query->where('method', $method));

        if (! empty($filters['search'])) {
            $search = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($filters['search'])).'%';
            $visits->whereHas('member', fn ($members) => $members->whereRaw("LOWER(number) LIKE ? ESCAPE '!'", [$search])
                ->orWhereHas('user', fn ($users) => $users->whereRaw("LOWER(name) LIKE ? ESCAPE '!'", [$search])));
        }

        return Inertia::render('admin/visits', [
            'filters' => $filters,
            'visits' => $visits->latest('checked_in_at')->latest('id')->paginate(20)->withQueryString(),
        ]);
    }
}
