<?php

namespace Modules\Wiki\Console;

use Illuminate\Console\Command;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\ProviderConfigs;

class HealthCommand extends Command
{
    protected $signature = 'wiki:health';

    protected $description = 'Check Wiki module wiring';

    public function handle()
    {
        /** @var ProviderRegistry $registry */
        $registry = app(ProviderRegistry::class);
        $providers = $registry->choices();
        $configs = ProviderConfigs::all();
        $this->info('providers: '.implode(', ', array_keys($providers)));
        $this->info('provider_configs: '.count($configs));
        $this->info('legacy_base_url: '.(InstanceSettings::baseUrl() !== '' ? 'set' : 'empty'));
        $this->info('teams_module: '.(class_exists('\Team') ? 'yes' : 'no'));

        return 0;
    }
}
