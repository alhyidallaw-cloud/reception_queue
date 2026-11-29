<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Outcome;
use App\Enums\VisitStatus;
use App\Http\Controllers\Controller;
use App\Models\Bank;
use App\Models\Desk;
use App\Models\DisplayCall;
use App\Models\Visit;
use App\Models\WhatsappLog;
use App\Services\QueueService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class OverviewController extends Controller
{
    /** بعد كم دقيقة انتظار يُعتبر العميل متأخرًا (نفس حد قائمة الانتظار عند الموظفين) */
    public const LATE_MINUTES = 20;

    /** بعد كم دقيقة على «تم النداء» بلا بدء خدمة يظهر تنبيه للمكتب */
    public const STUCK_CALL_MINUTES = 5;

    public function index(Request $request, ReportService $reports, QueueService $queue)
    {
        $today = $reports->build(today(), today());

        $waiting = $queue->waitingQuery()
            ->with('customer', 'ticket', 'assignedDesk', 'deal.visits.ticket', 'deal.visits.customer')
            ->get();

        $active = Visit::query()
            ->whereIn('status', VisitStatus::active())
            ->with('employee', 'ticket', 'desk', 'customer', 'deal.visits.ticket', 'deal.visits.customer')
            ->get();

        $calls = DisplayCall::query()->where('created_at', '>=', today())->latest('id')->limit(10)->get();

        $now = now();
        $lateSeconds = self::LATE_MINUTES * 60;

        $late = $waiting->filter(fn ($v) => $v->ticket && $v->ticket->issued_at->diffInSeconds($now) >= $lateSeconds)->values();

        $stuck = $active->filter(fn ($v) => $v->status === VisitStatus::Called
            && $v->called_at
            && $v->called_at->diffInSeconds($now) >= self::STUCK_CALL_MINUTES * 60)->values();

        // عدد مرات نداء كل تذكرة اليوم (لكشف النداء المتكرر)
        $callCounts = DisplayCall::query()
            ->where('created_at', '>=', today())
            ->selectRaw('ticket_no, count(*) as n')
            ->groupBy('ticket_no')
            ->pluck('n', 'ticket_no');

        // البنوك اليوم: كل بنك كم عميل جاب، وكم صفقة انتهت «مكتملة» (الصفقة المربوطة تُحسب مرة واحدة)
        $bankNames = Bank::query()->pluck('name', 'id');
        $bankStats = Visit::query()
            ->whereBetween('created_at', [today(), today()->endOfDay()])
            ->get(['id', 'bank_id', 'deal_id', 'customer_type', 'status', 'outcome'])
            ->groupBy(fn ($v) => $v->bank_id ?? 0)
            ->map(function ($g, $id) use ($bankNames) {
                $done = $g->where('outcome', Outcome::Completed)->unique(fn ($v) => $v->deal_id ? 'd'.$v->deal_id : 'v'.$v->id);

                return [
                    'name' => $id ? ($bankNames[$id] ?? __('بنك محذوف')) : __('أخرى (ليس عن طريق بنك)'),
                    'is_bank' => (bool) $id,
                    'count' => $g->count(),
                    'buyers' => $g->where('customer_type', \App\Enums\CustomerType::Buyer)->count(),
                    'sellers' => $g->where('customer_type', \App\Enums\CustomerType::Seller)->count(),
                    'completed' => $done->count(),
                    'missing' => $g->where('outcome', Outcome::MissingDocs)->unique(fn ($v) => $v->deal_id ? 'd'.$v->deal_id : 'v'.$v->id)->count(),
                ];
            })
            ->sortBy([['completed', 'desc'], ['count', 'desc']])
            ->values();

        $data = [
            'bankStats' => $bankStats,
            'topBank' => $bankStats->first(fn ($b) => $b['is_bank'] && $b['completed'] > 0),
            'agentStats' => collect($today['agents']),
            'today' => $today,
            'waiting' => $waiting,
            'active' => $active,
            'desks' => Desk::query()->active()->ordered()->with('users')->get(),
            'calls' => $calls,
            'callCounts' => $callCounts,
            'late' => $late,
            'stuck' => $stuck,
            'lateMinutes' => self::LATE_MINUTES,
            'waFailed' => WhatsappLog::query()->where('status', 'failed')->where('created_at', '>=', today()->subDays(7))->count(),
            'waPending' => WhatsappLog::query()->where('status', 'queued')->where('created_at', '>=', today())->where('created_at', '<=', $now->copy()->subMinutes(10))->count(),
        ];

        // التحديث المباشر: الصفحة تطلب نفسها كل بضع ثوانٍ وتستبدل الجزء الحي فقط
        if ($request->boolean('partial')) {
            return response()
                ->view('admin.partials.overview-live', $data)
                ->header('Cache-Control', 'no-store');
        }

        return view('admin.overview', $data);
    }
}
