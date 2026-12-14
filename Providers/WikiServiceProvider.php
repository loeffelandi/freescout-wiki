<?php

namespace Modules\Wiki\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\WikiRetention;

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

        \Eventy::addAction('conversation.deleted', function ($conversation) {
            if ($conversation && !empty($conversation->id)) {
                WikiRetention::forgetConversationIds([(int) $conversation->id]);
            }
        }, 20, 1);

        \Eventy::addAction('conversations.before_delete_forever', function ($ids) {
            WikiRetention::forgetConversationIds($ids);
        }, 20, 1);

        \Eventy::addAction('conversation.user_replied', function ($conversation, $thread) {
            try {
                \Modules\Wiki\Support\ShareSentMarker::fromReply($conversation, $thread);
            } catch (\Throwable $e) {
                \Helper::logException($e);
            }
        }, 20, 2);

        \Eventy::addAction('conversation.created_by_user', function ($conversation, $thread) {
            try {
                \Modules\Wiki\Support\ShareSentMarker::fromReply($conversation, $thread);
            } catch (\Throwable $e) {
                \Helper::logException($e);
            }
        }, 20, 2);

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

            return $settings;
        }, 20, 2);

        \Eventy::addFilter('settings.section_params', function ($params, $section) {
            if ($section !== 'wiki') {
                return $params;
            }

            return [
                'settings' => [
                    'wiki.base_url' => [],
                ],
                'validator_rules' => [
                    'settings.wiki.base_url' => ['required', function ($attribute, $value, $fail) {
                        if (!InstanceSettings::isValidBaseUrl($value)) {
                            $fail(__('Base URL must be an https URL with a host.'));
                        }
                    }],
                ],
            ];
        }, 20, 2);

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
