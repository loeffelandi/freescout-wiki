<?php

namespace Modules\Wiki\Knowledge;

/**
 * Resolves providers by id. The core never imports a concrete Outline client.
 */
class ProviderRegistry
{
    /** @var array<string, KnowledgeProvider> */
    protected $providers = [];

    /**
     * @param KnowledgeProvider $provider
     * @return void
     */
    public function register(KnowledgeProvider $provider)
    {
        $this->providers[$provider->id()] = $provider;
    }

    /**
     * @param string $id
     * @return KnowledgeProvider|null
     */
    public function get($id)
    {
        return isset($this->providers[$id]) ? $this->providers[$id] : null;
    }

    /**
     * @return array<int, KnowledgeProvider>
     */
    public function all()
    {
        return array_values($this->providers);
    }

    /**
     * @return array<string, string> id => label
     */
    public function choices()
    {
        $out = [];
        foreach ($this->providers as $id => $provider) {
            $label = $provider->label();
            if (method_exists($provider, 'isBeta') && $provider->isBeta()) {
                $label .= ' (Beta)';
            }
            $out[$id] = $label;
        }

        return $out;
    }
}
