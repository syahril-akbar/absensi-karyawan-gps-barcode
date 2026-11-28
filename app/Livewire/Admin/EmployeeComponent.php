<?php

namespace App\Livewire\Admin;

use App\Livewire\Forms\UserForm;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class EmployeeComponent extends Component
{
    use WithPagination, InteractsWithBanner, WithFileUploads;

    public UserForm $form;
    public $deleteName = null;
    public $creating = false;
    public $editing = false;
    public $confirmingDeletion = false;
    public $selectedId = null;
    public $showDetail = null;
    public bool $confirmingPasswordReset = false;
    public ?string $resetPasswordUserId = null;
    public ?string $resetPasswordUserName = null;
    public bool $passwordResetSucceeded = false;
    public ?string $resetSuccessName = null;

    # filter
    public ?string $division = null;
    public ?string $jobTitle = null;
    public ?string $education = null;
    public ?string $search = null;

    public function show($id)
    {
        $this->form->setUser(User::find($id));
        $this->showDetail = true;
    }

    public function showCreating()
    {
        $this->form->resetErrorBag();
        $this->form->reset();
        $this->creating = true;
        $this->form->password = 'password';
    }

    public function create()
    {
        $email = $this->form->email;
        $this->form->store();
        if ($email) {
            $created = User::where('email', $email)->first();
            if ($created) {
                app(\App\Services\LogbookIntegrationService::class)
                    ->syncUserToLogbook($created, true, true, now('Asia/Makassar')->toDateString());
            }
        }
        $this->creating = false;
        $this->banner(__('Created successfully.'));
    }

    public function edit($id)
    {
        $this->form->resetErrorBag();
        $this->form->reset();
        $this->editing = true;
        /** @var User $user */
        $user = User::find($id);
        $this->form->setUser($user);
    }

    public function update()
    {
        $this->form->update();
        if ($this->form->user) {
            app(\App\Services\LogbookIntegrationService::class)->syncUserToLogbook($this->form->user->fresh(), true);
        }
        $this->editing = false;
        $this->banner(__('Updated successfully.'));
    }

    public function deleteProfilePhoto()
    {
        $this->form->deleteProfilePhoto();
    }

    public function confirmDeletion($id, $name)
    {
        $this->deleteName = $name;
        $this->confirmingDeletion = true;
        $this->selectedId = $id;
    }

    public function delete()
    {
        $user = User::find($this->selectedId);

        if ($user->attendances()->exists()) {
            $this->confirmingDeletion = false;
            $this->selectedId = null;
            $this->deleteName = null;
            $this->dangerBanner(__('Cannot delete because this employee has attendance records.'));
            return;
        }

        $this->form->setUser($user)->delete();
        app(\App\Services\LogbookIntegrationService::class)->syncUserToLogbook($user, false);
        $this->confirmingDeletion = false;
        $this->banner(__('Deleted successfully.'));
    }

    public function resetDevice($userId)
    {
        User::find($userId)?->update(['device_token' => null]);
        $this->banner('Perangkat berhasil direset.');
    }

    public function confirmPasswordReset(string $userId, string $name): void
    {
        abort_unless(Auth::user()?->isAdmin || Auth::user()?->isSuperadmin, 403);

        $this->resetPasswordUserId = $userId;
        $this->resetPasswordUserName = $name;
        $this->confirmingPasswordReset = true;
    }

    public function executePasswordReset(): void
    {
        abort_unless(Auth::user()?->isAdmin || Auth::user()?->isSuperadmin, 403);

        if (! $this->resetPasswordUserId) {
            return;
        }

        $user = User::where('group', 'user')->findOrFail($this->resetPasswordUserId);
        $user->forceFill([
            'password' => Hash::make('password'),
        ])->save();

        $this->confirmingPasswordReset = false;
        $this->resetPasswordUserId = null;
        $this->resetPasswordUserName = null;
        $this->resetSuccessName = $user->name;
        $this->passwordResetSucceeded = true;
        $this->banner("Kata sandi {$user->name} berhasil direset menjadi: password");
    }

    public function render()
    {
        $users = User::where('group', 'user')
            ->when($this->search, function (Builder $q) {
                return $q->where('name', 'like', '%' . $this->search . '%')
                    ->orWhere('nip', 'like', '%' . $this->search . '%')
                    ->orWhere('email', 'like', '%' . $this->search . '%')
                    ->orWhere('phone', 'like', '%' . $this->search . '%');
            })
            ->when($this->division, fn (Builder $q) => $q->where('division_id', $this->division))
            ->when($this->jobTitle, fn (Builder $q) => $q->where('job_title_id', $this->jobTitle))
            ->when($this->education, fn (Builder $q) => $q->where('education_id', $this->education))
            ->orderBy('name')
            ->paginate(20);
        return view('livewire.admin.employees', ['users' => $users]);
    }
}
