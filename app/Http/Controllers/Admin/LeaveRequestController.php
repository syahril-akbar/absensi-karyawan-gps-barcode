<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class LeaveRequestController extends Controller
{
    public function index()
    {
        return view('admin.leave-requests.index');
    }

    public function report(Request $request)
    {
        $validated = $request->validate([
            'status' => 'nullable|in:pending,approved,rejected,all',
            'type' => 'nullable|in:excused,sick,all',
            'date' => 'nullable|date_format:Y-m-d',
            'month' => 'nullable|date_format:Y-m',
            'week' => 'nullable|string',
            'division' => 'nullable|exists:divisions,id',
            'jobTitle' => 'nullable|exists:job_titles,id',
            'search' => 'nullable|string|max:255',
        ]);

        $status = $validated['status'] ?? 'all';
        $type = $validated['type'] ?? null;
        $date = $validated['date'] ?? null;
        $month = $validated['month'] ?? null;
        $week = $validated['week'] ?? null;
        $division = $validated['division'] ?? null;
        $jobTitle = $validated['jobTitle'] ?? null;
        $search = $validated['search'] ?? null;

        $requests = LeaveRequest::with(['user.division', 'user.jobTitle', 'reviewer'])
            ->filter(
                status: $status,
                type: $type,
                month: $month,
                week: $week,
                date: $date,
                division: $division,
                jobTitle: $jobTitle,
                search: $search,
            )
            ->orderByDesc('from_date')
            ->orderByDesc('created_at')
            ->get();

        $start = null;
        $end = null;
        if ($week) {
            try {
                $start = Carbon::parse($week)->settings(['formatFunction' => 'translatedFormat'])->startOfWeek();
                $end = Carbon::parse($week)->settings(['formatFunction' => 'translatedFormat'])->endOfWeek();
            } catch (\Throwable) {
                $week = null;
            }
        }

        $summary = [
            'total' => $requests->count(),
            'pending' => $requests->where('status', 'pending')->count(),
            'approved' => $requests->where('status', 'approved')->count(),
            'rejected' => $requests->where('status', 'rejected')->count(),
            'excused' => $requests->where('type', 'excused')->count(),
            'sick' => $requests->where('type', 'sick')->count(),
            'total_days' => $requests->sum('duration_days'),
        ];

        $pdf = Pdf::loadView('admin.leave-requests.report', [
            'requests' => $requests,
            'status' => $status,
            'type' => $type,
            'date' => $date,
            'month' => $month,
            'week' => $week,
            'start' => $start,
            'end' => $end,
            'division' => $division,
            'jobTitle' => $jobTitle,
            'search' => $search,
            'summary' => $summary,
        ])->setPaper('a4', 'landscape');

        return $pdf->stream('laporan-pengajuan-izin.pdf');
    }
}
