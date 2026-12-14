<?php

namespace Modules\Wiki\Console;

use Illuminate\Console\Command;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;

class HealthCommand extends Command
{
    protected $signature = 'wiki:health';

    protected $description = 'Check Wiki module wiring';

    public function handle()
    {
        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $providers = $registry->choices();
        $this->info('providers: '.implode(', ', array_keys($providers)));
        $this->info('base_url: '.(InstanceSettings::baseUrl() !== '' ? 'set' : 'empty'));
        $this->info('admin_key: '.(InstanceSettings::hasAdminKey() ? 'set' : 'empty'));
        $this->info('teams_module: '.(class_exists('\Team') ? 'yes' : 'no'));

        return 0;
    }
}
