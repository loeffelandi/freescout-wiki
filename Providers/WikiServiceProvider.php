<?php

namespace Modules\Wiki\Providers;

use Illuminate\Support\ServiceProvider;
use Modules\Wiki\Knowledge\BookStack\BookStackProvider;
use Modules\Wiki\Knowledge\Confluence\ConfluenceProvider;
use Modules\Wiki\Knowledge\Docmost\DocmostProvider;
use Modules\Wiki\Knowledge\Outline\OutlineProvider;
use Modules\Wiki\Knowledge\ProviderRegistry;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\ProviderConfigs;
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
            $registry->register(new DocmostProvider());
            $registry->register(new BookStackProvider());
            $registry->register(new ConfluenceProvider());

            return $registry;
        });
    }

    public function boot()
    {
        $this->loadMigrationsFrom(__DIR__.'/../Database/Migrations');
        $this->loadViewsFrom(__DIR__.'/../Resources/views', 'wiki');
        $this->loadJsonTranslationsFrom(__DIR__.'/../Resources/lang');
        $this->hooks();

        try {
            ProviderConfigs::migrateFromLegacy(app(ProviderRegistry::class));
        } catch (\Throwable $e) {
            if (class_exists('\Helper')) {
                \Helper::logException($e);
            }
        }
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
            $registry = app(ProviderRegistry::class);
            $configs = [];
            foreach (ProviderConfigs::all() as $row) {
                $configs[] = array_merge($row, [
                    'team_count' => ProviderConfigs::countTeamReferences($row['id']),
                ]);
            }
            $settings['wiki.provider_configs'] = $configs;
            $typeChoices = [];
            foreach ($registry->all() as $provider) {
                $id = $provider->id();
                if ($id === 'fake') {
                    continue;
                }
                $label = $provider->label();
                if (method_exists($provider, 'isBeta') && $provider->isBeta()) {
                    $label .= ' (Beta)';
                }
                $typeChoices[$id] = $label;
            }
            $settings['wiki.provider_types'] = $typeChoices;
            $settings['wiki.ai_endpoint'] = InstanceSettings::aiEndpoint();
            $settings['wiki.ai_model'] = InstanceSettings::aiModel();
            $settings['wiki.ai_api_key'] = '';
            $settings['wiki.ai_has_key'] = InstanceSettings::aiApiKey() !== '';
            $providers = [];
            foreach ($registry->all() as $provider) {
                $id = $provider->id();
                if ($id === 'fake') {
                    continue;
                }
                $label = $provider->label();
                if (method_exists($provider, 'isBeta') && $provider->isBeta()) {
                    $label .= ' (Beta)';
                }
                $providers[$id] = [
                    'id' => $id,
                    'label' => $label,
                    'supports_draft' => method_exists($provider, 'supportsUnpublishedDraft') ? $provider->supportsUnpublishedDraft() : false,
                    'policy' => InstanceSettings::draftPublishPolicy($id, $provider),
                ];
            }
            $settings['wiki.draft_providers'] = $providers;

            return $settings;
        }, 20, 2);

        \Eventy::addFilter('settings.section_params', function ($params, $section) {
            if ($section !== 'wiki') {
                return $params;
            }

            return [
                'settings' => [
                    'wiki.ai_endpoint' => [],
                    'wiki.ai_api_key' => [],
                    'wiki.ai_model' => [],
                    'wiki.draft_publish_policies' => [],
                    'wiki.provider_configs' => [],
                    'wiki.provider_config_new' => [],
                    'wiki.provider_configs_delete' => [],
                ],
                'validator_rules' => [
                    'settings.wiki.ai_endpoint' => ['nullable', function ($attribute, $value, $fail) {
                        $value = trim((string) $value);
                        if ($value !== '' && !InstanceSettings::isValidAiEndpoint($value)) {
                            $fail(__('AI endpoint must be an https URL with a host.'));
                        }
                    }],
                ],
            ];
        }, 20, 2);

        \Eventy::addFilter('settings.before_save', function ($request, $section, $settings) {
            if ($section !== 'wiki') {
                return $request;
            }
            $incoming = $request->settings ?? [];
            if (!is_array($incoming)) {
                return $request;
            }

            $registry = app(ProviderRegistry::class);
            $configError = null;

            if (!empty($incoming['wiki.provider_configs_delete']) && is_array($incoming['wiki.provider_configs_delete'])) {
                foreach ($incoming['wiki.provider_configs_delete'] as $deleteId) {
                    $del = ProviderConfigs::delete((string) $deleteId);
                    if ($del === 'in_use') {
                        $configError = __('Cannot delete a provider that is still used by a team.');
                        break;
                    }
                }
            }

            if ($configError === null && isset($incoming['wiki.provider_configs']) && is_array($incoming['wiki.provider_configs'])) {
                foreach ($incoming['wiki.provider_configs'] as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $id = isset($row['id']) ? (string) $row['id'] : '';
                    if ($id === '') {
                        continue;
                    }
                    // Skip rows marked for delete.
                    $deletes = isset($incoming['wiki.provider_configs_delete']) && is_array($incoming['wiki.provider_configs_delete'])
                        ? $incoming['wiki.provider_configs_delete']
                        : [];
                    if (in_array($id, $deletes, true)) {
                        continue;
                    }
                    $res = ProviderConfigs::upsert([
                        'id' => $id,
                        'label' => (string) ($row['label'] ?? ''),
                        'type' => (string) ($row['type'] ?? ''),
                        'base_url' => (string) ($row['base_url'] ?? ''),
                    ], $registry);
                    if (empty($res['ok'])) {
                        $err = (string) ($res['error'] ?? '');
                        $configError = $err === 'invalid_base_url'
                            ? __('Base URL must be an https URL with a host.')
                            : ($err === 'unknown_type' || $err === 'invalid_type'
                                ? __('Unknown provider.')
                                : __('Could not save provider.'));
                        break;
                    }
                }
            }

            if ($configError === null && isset($incoming['wiki.provider_config_new']) && is_array($incoming['wiki.provider_config_new'])) {
                $new = $incoming['wiki.provider_config_new'];
                $newLabel = trim((string) ($new['label'] ?? ''));
                $newType = trim((string) ($new['type'] ?? ''));
                $newUrl = trim((string) ($new['base_url'] ?? ''));
                if ($newLabel !== '' || $newType !== '' || $newUrl !== '') {
                    $res = ProviderConfigs::upsert([
                        'label' => $newLabel,
                        'type' => $newType,
                        'base_url' => $newUrl,
                    ], $registry);
                    if (empty($res['ok'])) {
                        $err = (string) ($res['error'] ?? '');
                        $configError = $err === 'invalid_base_url'
                            ? __('Base URL must be an https URL with a host.')
                            : ($err === 'missing_label'
                                ? __('Display name is required.')
                                : ($err === 'unknown_type' || $err === 'invalid_type'
                                    ? __('Unknown provider.')
                                    : __('Could not save provider.')));
                    }
                }
            }

            if ($configError !== null) {
                $request->session()->flash('flash_error', $configError);
            }

            if (isset($incoming['wiki.draft_publish_policies']) && is_array($incoming['wiki.draft_publish_policies'])) {
                $toSave = [];
                foreach ($incoming['wiki.draft_publish_policies'] as $providerId => $policy) {
                    $provider = $registry->get((string) $providerId);
                    if ($provider && method_exists($provider, 'supportsUnpublishedDraft') && !$provider->supportsUnpublishedDraft()) {
                        $toSave[$providerId] = InstanceSettings::DRAFT_POLICY_PUBLISH;
                    } else {
                        $toSave[$providerId] = (string) $policy;
                    }
                }
                InstanceSettings::saveDraftPublishPolicies($toSave);
            }
            $endpoint = isset($incoming['wiki.ai_endpoint']) ? trim((string) $incoming['wiki.ai_endpoint']) : '';
            $model = isset($incoming['wiki.ai_model']) ? trim((string) $incoming['wiki.ai_model']) : '';
            $apiKey = isset($incoming['wiki.ai_api_key']) ? trim((string) $incoming['wiki.ai_api_key']) : '';
            if ($apiKey === '********') {
                $apiKey = '';
            }

            $saved = InstanceSettings::saveAi($endpoint, $apiKey, $model);
            if ($saved !== true) {
                $messages = [
                    'invalid_ai_endpoint' => __('AI endpoint must be an https URL with a host.'),
                    'missing_ai_model' => __('AI model is required when an endpoint is set.'),
                    'missing_ai_key' => __('AI API key is required when an endpoint is set.'),
                ];
                $request->session()->flash('flash_error', $messages[$saved] ?? __('Could not save AI settings.'));
            }

            // Persist sealed key, policies, and provider configs ourselves.
            unset(
                $incoming['wiki.ai_api_key'],
                $incoming['wiki.ai_endpoint'],
                $incoming['wiki.ai_model'],
                $incoming['wiki.draft_publish_policies'],
                $incoming['wiki.provider_configs'],
                $incoming['wiki.provider_config_new'],
                $incoming['wiki.provider_configs_delete'],
                $incoming['wiki.base_url']
            );
            $request->merge(['settings' => $incoming]);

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
