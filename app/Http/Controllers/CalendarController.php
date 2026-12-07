<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    private const COLORS = ['blue', 'red', 'green', 'yellow', 'purple', 'gray'];

    public function index(Request $request)
    {
        $m = (string) $request->query('m');
        $month = preg_match('/^\d{4}-\d{2}$/', $m) && (int) substr($m, 5) >= 1 && (int) substr($m, 5) <= 12
            ? Carbon::createFromFormat('!Y-m', $m)
            : Carbon::now('Asia/Jakarta')->startOfMonth();

        $start = $month->copy()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $events = $request->user()->calendarEvents()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn ($event) => $event->date->format('Y-m-d'));

        return view('calendar.index', [
            'month'  => $month,
            'days'   => CarbonPeriod::create($start, $end),
            'events' => $events,
            'prev'   => $month->copy()->subMonth()->format('Y-m'),
            'next'   => $month->copy()->addMonth()->format('Y-m'),
            'today'  => Carbon::now('Asia/Jakarta')->toDateString(),
        ]);
    }

    public function store(Request $request)
    {
        $event = $request->user()->calendarEvents()->create($this->validated($request));

        return $this->backToMonth($event);
    }

    public function update(Request $request, CalendarEvent $event)
    {
        $this->checkOwner($request, $event);
        $event->update($this->validated($request));

        return $this->backToMonth($event);
    }

    public function destroy(Request $request, CalendarEvent $event)
    {
        $this->checkOwner($request, $event);
        $event->delete();

        return $this->backToMonth($event);
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title'      => 'required|string|max:255',
            'date'       => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'color'      => ['required', Rule::in(self::COLORS)],
            'notes'      => 'nullable|string|max:2000',
        ]);
    }

    private function backToMonth(CalendarEvent $event)
    {
        return redirect()->route('calendar.index', ['m' => $event->date->format('Y-m')]);
    }

    private function checkOwner(Request $request, CalendarEvent $event): void
    {
        abort_unless((int) $event->user_id === (int) $request->user()->id, 403);
    }
}