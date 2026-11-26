<?php

namespace App\Livewire\Admin;

use App\Support\Settings;
use Laravel\Jetstream\InteractsWithBanner;
use Livewire\Component;

class GeneralSettingsComponent extends Component
{
    use InteractsWithBanner;

    public $registration_enabled = true;
    public $registration_message = '';
    public $logbook_bypass_on_outage = false;

    public function mount()
    {
        $this->registration_enabled = Settings::getBool('registration.enabled');
        $this->registration_message = Settings::get('registration.message');
        $this->logbook_bypass_on_outage = Settings::getBool('logbook.bypass_on_outage', (bool) config('services.logbook.bypass_on_outage', false));
    }

    public function save()
    {
        $this->validate([
            'registration_message' => ['nullable', 'string', 'max:500'],
        ]);

        Settings::setMany([
            'registration.enabled' => $this->registration_enabled ? '1' : '0',
            'registration.message' => $this->registration_message,
            'logbook.bypass_on_outage' => $this->logbook_bypass_on_outage ? '1' : '0',
        ]);

        $this->banner(__('Updated successfully.'));
    }

    public function render()
    {
        return view('livewire.admin.general-settings');
    }
}