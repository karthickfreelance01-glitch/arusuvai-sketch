<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Admin → Offers & Coupons. */
class CouponController extends Controller
{
    public function index(Request $request)
    {
        $today = today();
        $birthdays = User::whereNotNull('birthday')->where('is_admin', false)->get()->map(function ($u) use ($today) {
            $b = $u->birthday->copy()->year($today->year);
            if ($b->lt($today)) {
                $b->addYear();
            }
            $u->next_birthday = $b;

            return $u;
        })->filter(fn ($u) => $u->next_birthday->lte($today->copy()->addDays(30)))->sortBy('next_birthday');

        return view('admin.marketing', [
            'coupons'   => Coupon::orderByDesc('active')->orderBy('code')->get(),
            'edit'      => $request->query('edit') ? Coupon::find($request->query('edit')) : null,
            'birthdays' => $birthdays,
            'renewalRate' => $this->renewalRate(),
            'discounts' => (int) Subscription::where('payment_status', 'paid')->where('paid_at', '>=', now()->startOfMonth())->sum('discount'),
        ]);
    }

    public function store(Request $request)
    {
        Coupon::create($this->validated($request));

        return redirect()->route('admin.marketing')->with('status', __('Coupon created'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validated($request, $coupon));

        return redirect()->route('admin.marketing')->with('status', __('Coupon updated'));
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return redirect()->route('admin.marketing')->with('status', __('Coupon deleted'));
    }

    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);
        $d = $request->validate([
            'code'        => ['required', 'alpha_num', 'max:30', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'type'        => 'required|in:percent,fixed',
            'value'       => 'required|integer|min:1|max:100000',
            'label'       => 'nullable|string|max:120',
            'max_uses'    => 'nullable|integer|min:1',
            'valid_until' => 'nullable|date',
        ]);
        if ($d['type'] === 'percent' && $d['value'] > 100) {
            abort(back()->withErrors(['value' => __('A percent discount cannot be more than 100.')])->withInput());
        }

        return $d + ['active' => $request->boolean('active')];
    }

    /** Share of subscriptions that ended in the last 90 days and were followed by a new paid one. */
    private function renewalRate(): ?int
    {
        $ended = Subscription::where('payment_status', 'paid')->whereBetween('end_date', [today()->subDays(90), today()])->whereNotNull('user_id')->get();
        if ($ended->isEmpty()) {
            return null;
        }
        $renewed = $ended->filter(fn ($s) => Subscription::where('user_id', $s->user_id)->where('payment_status', 'paid')->where('start_date', '>', $s->start_date)->exists())->count();

        return (int) round($renewed / $ended->count() * 100);
    }
}
