<?php

namespace Modules\Wiki\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;

class WikiServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->mergeConfigFrom(__DIR__.'/../Config/config.php', 'wiki');
        $this->commands([
            \Modules\Wiki\Console\HealthCommand::class,
        ]);

        $this->app->singleton(ProviderRegistry::class, function () {
            $registry = new ProviderRegistry();
            $registry->register(new OutlineProvider());

            return $registry;
        });
    }

    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'wiki');
        $this->loadJsonTranslationsFrom(__DIR__.'/../Resources/lang');
        $this->hooks();
    }

    protected function hooks()
    {
        \Eventy::addFilter('stylesheets', function ($styles) {
            $styles[] = \Module::getPublicPath('wiki').'/css/module.css';

            return $styles;
        });

        \Eventy::addFilter('javascripts', function ($javascripts) {
            $javascripts[] = \Module::getPublicPath('wiki').'/js/module.js';

            return $javascripts;
        });

        \Eventy::addAction('conversation.after_prev_convs', function ($customer, $conversation, $mailbox) {
            if (!auth()->check() || !$conversation) {
                return;
            }
            $panel = \Modules\Wiki\Support\TicketPanel::payload(auth()->user(), $conversation);
            if (!$panel['allowed']) {
                return;
            }
            echo \View::make('wiki::partials.sidebar', [
                'conversation' => $conversation,
                'mailbox' => $mailbox,
                'customer' => $customer,
                'panel' => $panel,
            ])->render();
        }, 35, 3);

        \Eventy::addAction('conversation.created_by_customer', function ($conversation, $thread, $customer) {
            try {
                \Modules\Wiki\Support\InboundSearch::handle($conversation, $thread);
            } catch (\Throwable $e) {
                \Helper::logException($e);
            }
        }, 20, 3);

        \Eventy::addAction('conversation.customer_replied', function ($conversation, $thread, $customer) {
            try {
                \Modules\Wiki\Support\InboundSearch::handle($conversation, $thread);
            } catch (\Throwable $e) {
                \Helper::logException($e);
            }
        }, 20, 3);

        \Eventy::addFilter('settings.sections', function ($sections) {
            $sections['wiki'] = [
                'title' => __('Wiki'),
                'icon' => 'book',
                'order' => 640,
            ];

            return $sections;
        }, 40);

        \Eventy::addFilter('settings.section_settings', function ($settings, $section) {
            if ($section !== 'wiki') {
                return $settings;
            }
            $settings['wiki.base_url'] = InstanceSettings::baseUrl();
            $settings['wiki.admin_api_key'] = '';

            return $settings;
        }, 20, 2);

        \Eventy::addFilter('settings.section_params', function ($params, $section) {
            if ($section !== 'wiki') {
                return $params;
            }

            return [
                'settings' => [
                    'wiki.base_url' => [],
                    'wiki.admin_api_key' => [
                        'encrypt' => true,
                        'safe_password' => true,
                    ],
                ],
            ];
        }, 20, 2);

        \Eventy::addFilter('settings.before_save', function ($request, $section, $settings) {
            if ($section !== 'wiki') {
                return $request;
            }
            // Keep the previous admin key: FreeScout skips values that are only asterisks.
            $key = (string) $request->input('settings.wiki.admin_api_key', '');
            if ($key === '' && InstanceSettings::hasAdminKey()) {
                $merged = (array) $request->input('settings', []);
                $merged['wiki.admin_api_key'] = '********';
                $request->merge(['settings' => $merged]);
            }

            return $request;
        }, 20, 3);

        \Eventy::addFilter('settings.view', function ($view, $section) {
            if ($section !== 'wiki') {
                return $view;
            }

            return 'wiki::settings';
        }, 20, 2);

        \Eventy::addFilter('menu.selected', function ($menu) {
            if (\Route::is('wiki.teams') || \Route::is('wiki.teams.edit') || \Route::is('wiki.teams.save')) {
                $menu['manage']['wiki'] = true;
            }

            return $menu;
        });

        \Eventy::addAction('menu.manage.after_mailboxes', function () {
            if (!auth()->user() || !auth()->user()->isAdmin()) {
                return;
            }
            ?>
            <li <?php echo \App\Misc\Helper::menuSelectedHtml('wiki'); ?>>
                <a href="<?php echo e(route('wiki.teams')); ?>">
                    <i class="glyphicon glyphicon-book"></i> <?php echo e(__('Wiki teams')); ?>
                </a>
            </li>
            <?php
        });
    }
}
