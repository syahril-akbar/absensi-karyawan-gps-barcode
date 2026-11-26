<?php

namespace App\Livewire\Admin\MasterData;

use App\Models\Division;
use Illuminate\Support\Facades\Auth;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Component;

class DivisionComponent extends Component
{
    use InteractsWithBanner;

    public $name;
    public $deleteName = null;
    public $creating = false;
    public $editing = false;
    public $confirmingDeletion = false;
    public $selectedId = null;

    protected $rules = [
        'name' => ['required', 'string', 'max:255', 'unique:divisions'],
    ];

    public function showCreating()
    {
        $this->reset();
        $this->resetErrorBag();
        $this->creating = true;
    }

    public function create()
    {
        if (Auth::user()->isNotAdmin) {
            return abort(403);
        }
        $this->validate();
        $division = Division::create(['name' => $this->name]);
        app(\App\Services\LogbookIntegrationService::class)->syncUnitToLogbook($division->name);
        $this->creating = false;
        $this->name = null;
        $this->banner(__('Created successfully.'));
    }

    public function edit($id)
    {
        $this->resetErrorBag();
        $this->editing = true;
        $division = Division::find($id);
        $this->name = $division->name;
        $this->selectedId = $id;
    }

    public function update()
    {
        if (Auth::user()->isNotAdmin) {
            return abort(403);
        }
        $this->validate();
        $division = Division::find($this->selectedId);
        $oldName = $division->name;
        $division->update(['name' => $this->name]);
        app(\App\Services\LogbookIntegrationService::class)->syncUnitToLogbook($division->name, $oldName);
        $this->editing = false;
        $this->selectedId = null;
        $this->banner(__('Updated successfully.'));
    }

    public function confirmDeletion($id, $name)
    {
        $this->deleteName = $name;
        $this->confirmingDeletion = true;
        $this->selectedId = $id;
    }

    public function delete()
    {
        if (Auth::user()->isNotAdmin) {
            return abort(403);
        }
        $division = Division::find($this->selectedId);

        if ($division->users()->exists()) {
            $this->confirmingDeletion = false;
            $this->selectedId = null;
            $this->deleteName = null;
            $this->dangerBanner(__('Cannot delete because there are employees using this division.'));
            return;
        }

        $name = $division->name;
        $division->delete();
        app(\App\Services\LogbookIntegrationService::class)->syncUnitToLogbook($name, null, 'deactivate');
        $this->confirmingDeletion = false;
        $this->selectedId = null;
        $this->deleteName = null;
        $this->banner(__('Deleted successfully.'));
    }

    public function render()
    {
        $divisions = Division::all();
        return view('livewire.admin.master-data.division', ['divisions' => $divisions]);
    }
}
