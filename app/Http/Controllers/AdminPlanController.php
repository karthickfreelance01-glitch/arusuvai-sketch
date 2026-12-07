<?php

namespace App\Http\Controllers;

use App\Support\PlanStore;
use Illuminate\Http\Request;

/**
 * Admin → Plans & Prices: create, edit and delete the meal plans.
 * Each plan has two monthly prices: with Sunday (Mon–Sun) and
 * without Sunday (Mon–Sat).
 */
class AdminPlanController extends Controller
{
    public function index(Request $request)
    {
        $plans = PlanStore::all();
        $edit = $request->query('edit');

        return view('admin.plans', [
            'plans'   => $plans,
            'editKey' => isset($plans[$edit]) ? $edit : null,
            'editing' => $plans[$edit] ?? null,
        ]);
    }

    public function store(Request $request)
    {
        PlanStore::create($this->validated($request));

        return redirect()->route('admin.plans')->with('status', __('Plan added'));
    }

    public function update(Request $request, string $key)
    {
        abort_unless(PlanStore::exists($key), 404);
        PlanStore::update($key, $this->validated($request));

        return redirect()->route('admin.plans')->with('status', __('Plan updated'));
    }

    public function destroy(string $key)
    {
        abort_unless(PlanStore::exists($key), 404);
        if (PlanStore::count() <= 1) {
            return back()->withErrors(['plan' => __('At least one plan is needed.')]);
        }
        PlanStore::delete($key);

        return redirect()->route('admin.plans')->with('status', __('Plan deleted'));
    }

    private function validated(Request $request): array
    {
        $d = $request->validate([
            'name'           => 'required|string|max:60',
            'subtitle'       => 'nullable|string|max:80',
            'meals'          => 'required|integer|min:1|max:3',
            'price_with_sun' => 'required|integer|min:1|max:100000',
            'price_no_sun'   => 'required|integer|min:1|max:100000',
            'early_stop'     => 'required|integer|min:0|max:10000',
            'badge'          => 'nullable|string|max:30',
            'icon'           => 'nullable|string|max:8',
            'color'          => 'required|in:' . implode(',', array_keys(PlanStore::COLORS)),
            'perks'          => 'nullable|string|max:1000',
            'sort'           => 'nullable|integer|min:0|max:999',
        ]);

        return [
            'name'       => trim($d['name']),
            'meals'      => (int) $d['meals'],
            'subtitle'   => trim($d['subtitle'] ?? ''),
            'badge'      => trim($d['badge'] ?? ''),
            'color'      => $d['color'],
            'icon'       => trim($d['icon'] ?? '') ?: '🍛',
            'featured'   => $request->boolean('featured'),
            'active'     => $request->boolean('active'),
            'prices'     => ['mon-sun' => (int) $d['price_with_sun'], 'mon-sat' => (int) $d['price_no_sun']],
            'early_stop' => (int) $d['early_stop'],
            'perks'      => array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $d['perks'] ?? '')))),
            'sort'       => isset($d['sort']) ? (int) $d['sort'] : null,
        ];
    }
}
