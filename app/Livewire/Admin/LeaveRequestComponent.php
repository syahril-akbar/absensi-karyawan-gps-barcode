<?php

namespace App\Livewire\Admin;

use App\Models\Attendance;
use App\Models\Division;
use App\Models\JobTitle;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Component;
use Livewire\WithPagination;

class LeaveRequestComponent extends Component
{
    use InteractsWithBanner, WithPagination;

    public string $filter = 'pending';
    public ?string $type = null;
    public ?string $month = null;
    public ?string $week = null;
    public ?string $date = null;
    public ?string $division = null;
    public ?string $jobTitle = null;
    public ?string $search = null;

    public string $sortBy = 'created_at';
    public string $sortDir = 'desc';

    public ?string $rejectReason = null;
    public ?int $rejectingId = null;
    public bool $showDetailModal = false;
    public ?int $selectedRequestId = null;
    public bool $confirmingApproval = false;
    public ?int $approvingId = null;
    public string $approvingName = '';

    public function viewDetail($id): void
    {
        $this->selectedRequestId = $id;
        $this->showDetailModal = true;
    }

    public function confirmApprove($id): void
    {
        $leaveRequest = LeaveRequest::with('user')->findOrFail($id);
        $this->approvingId = $id;
        $this->approvingName = $leaveRequest->user?->name ?? '-';
        $this->confirmingApproval = true;
    }

    public function executeApprove(): void
    {
        $leaveRequest = LeaveRequest::with('user')->findOrFail($this->approvingId);
        $leaveRequest->update([
            'status' => 'approved',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
        ]);

        Carbon::parse($leaveRequest->from_date)
            ->range(Carbon::parse($leaveRequest->to_date))
            ->forEach(function (Carbon $date) use ($leaveRequest) {
                Attendance::updateOrCreate(
                    [
                        'user_id' => $leaveRequest->user_id,
                        'date' => $date->toDateString(),
                    ],
                    [
                        'status' => $leaveRequest->type,
                        'note' => $leaveRequest->note,
                        'attachment' => $leaveRequest->attachment,
                        'latitude' => $leaveRequest->latitude,
                        'longitude' => $leaveRequest->longitude,
                    ]
                );

                if ($leaveRequest->user) {
                    Attendance::clearUserAttendanceCache($leaveRequest->user, $date);
                }
            });

        $this->confirmingApproval = false;
        $this->approvingId = null;
        $this->approvingName = '';
        $this->rejectingId = null;
        $this->rejectReason = null;
        $this->banner('Pengajuan izin telah disetujui.');
    }

    public function confirmReject($id): void
    {
        $this->resetValidation();
        $this->rejectingId = $id;
        $this->rejectReason = null;
    }

    public function reject(): void
    {
        $this->validate(['rejectReason' => 'required|string|max:255']);

        LeaveRequest::findOrFail($this->rejectingId)->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $this->rejectReason,
        ]);

        $this->rejectingId = null;
        $this->rejectReason = null;
        $this->resetValidation();
        $this->banner('Pengajuan izin telah ditolak.');
    }

    public function cancelReject(): void
    {
        $this->rejectingId = null;
        $this->rejectReason = null;
        $this->resetValidation();
    }

    public function sort(string $column): void
    {
        $allowed = ['name', 'type', 'from_date', 'status', 'created_at'];
        if (! in_array($column, $allowed, true)) {
            return;
        }

        if ($this->sortBy === $column) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortBy = $column;
            $this->sortDir = $column === 'name' ? 'asc' : 'desc';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->filter = 'pending';
        $this->type = null;
        $this->month = null;
        $this->week = null;
        $this->date = null;
        $this->division = null;
        $this->jobTitle = null;
        $this->search = null;
        $this->resetPage();
    }

    public function clearPeriod(): void
    {
        $this->month = null;
        $this->week = null;
        $this->date = null;
        $this->resetPage();
    }

    public function updating($key): void
    {
        if (in_array($key, ['filter', 'type', 'division', 'jobTitle', 'search'], true)) {
            $this->resetPage();
        }
        if ($key === 'month') {
            $this->resetPage();
            $this->week = null;
            $this->date = null;
        }
        if ($key === 'week') {
            $this->resetPage();
            $this->month = null;
            $this->date = null;
        }
        if ($key === 'date') {
            $this->resetPage();
            $this->month = null;
            $this->week = null;
        }
    }

    public function render()
    {
        $query = LeaveRequest::with(['user.division', 'user.jobTitle', 'reviewer'])
            ->filter(
                status: $this->filter,
                type: $this->type,
                month: $this->month,
                week: $this->week,
                date: $this->date,
                division: $this->division,
                jobTitle: $this->jobTitle,
                search: $this->search,
            );

        if ($this->sortBy === 'name') {
            $query->orderBy(
                User::select('name')->whereColumn('users.id', 'leave_requests.user_id'),
                $this->sortDir
            );
        } else {
            $query->orderBy($this->sortBy, $this->sortDir);
        }

        $requests = $query->paginate(20);

        $detailRequest = $this->showDetailModal && $this->selectedRequestId
            ? LeaveRequest::with(['user.division', 'user.jobTitle', 'reviewer'])->find($this->selectedRequestId)
            : null;

        return view('livewire.admin.leave-requests', [
            'requests' => $requests,
            'pendingCount' => LeaveRequest::where('status', 'pending')->count(),
            'divisions' => Division::orderBy('name')->get(['id', 'name']),
            'jobTitles' => JobTitle::orderBy('name')->get(['id', 'name']),
            'detailRequest' => $detailRequest,
        ]);
    }
}
