<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerNotification;
use App\Models\MessageTemplate;
use App\Models\Subscription;
use Illuminate\Http\Request;

/**
 * Admin → Notifications: message templates, WhatsApp links per customer
 * and in-app notifications on the customer dashboard.
 */
class MessageController extends Controller
{
    public const AUDIENCES = [
        'active'  => 'All active subscribers',
        'renew'   => 'Renewals due in 7 days',
        'cash'    => 'Cash payment pending',
        'expired' => 'Expired in the last 60 days',
    ];

    public function index(Request $request)
    {
        $templates = MessageTemplate::orderBy('id')->get();
        $template = $templates->firstWhere('id', (int) $request->query('template')) ?? $templates->first();
        $audience = array_key_exists($request->query('audience'), self::AUDIENCES) ? $request->query('audience') : 'renew';

        return view('admin.notifications', [
            'templates' => $templates,
            'template'  => $template,
            'audience'  => $audience,
            'recipients' => $this->audience($audience),
            'edit'      => $request->query('edit') ? MessageTemplate::find($request->query('edit')) : null,
        ]);
    }

    public function store(Request $request)
    {
        $t = MessageTemplate::create($request->validate(['name' => 'required|string|max:80', 'body' => 'required|string|max:3000']));

        return redirect()->route('admin.notifications', ['template' => $t->id])->with('status', __('Template saved'));
    }

    public function update(Request $request, MessageTemplate $template)
    {
        $template->update($request->validate(['name' => 'required|string|max:80', 'body' => 'required|string|max:3000']));

        return redirect()->route('admin.notifications', ['template' => $template->id])->with('status', __('Template saved'));
    }

    public function destroy(MessageTemplate $template)
    {
        $template->delete();

        return redirect()->route('admin.notifications')->with('status', __('Template deleted'));
    }

    /** Post the message to the dashboard of every registered customer in the audience. */
    public function send(Request $request)
    {
        $data = $request->validate([
            'template_id' => 'required|exists:message_templates,id',
            'audience'    => 'required|in:' . implode(',', array_keys(self::AUDIENCES)),
            'title'       => 'required|string|max:150',
        ]);
        $template = MessageTemplate::find($data['template_id']);
        $sent = 0;
        foreach ($this->audience($data['audience'])->whereNotNull('user_id')->unique('user_id') as $s) {
            CustomerNotification::send($s->user_id, 'offer', '📣', $data['title'], mb_strimwidth($template->render($s), 0, 495, '…'));
            $sent++;
        }

        return back()->with('status', __('Sent to') . ' ' . $sent . ' ' . __('customer dashboards'));
    }

    private function audience(string $key)
    {
        return match ($key) {
            'active'  => Subscription::where('status', 'active')->whereDate('end_date', '>=', today())->orderBy('name')->get(),
            'renew'   => Subscription::renewalDue()->orderBy('end_date')->get(),
            'cash'    => Subscription::where('status', 'pending')->where('pay_method', 'cash')->latest()->get(),
            'expired' => Subscription::whereIn('status', ['active', 'paused', 'stopped'])->whereBetween('end_date', [today()->subDays(60), today()->subDay()])->orderByDesc('end_date')->get(),
        };
    }
}
