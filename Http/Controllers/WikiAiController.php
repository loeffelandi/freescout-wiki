<?php

namespace Modules\Wiki\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Wiki\Knowledge\CurlHttpTransport;
use Modules\Wiki\Support\InstanceSettings;
use Modules\Wiki\Support\TeamAccess;
use Modules\Wiki\Support\WikiAsk;

class WikiAiController extends Controller
{
    /**
     * Load OpenAI-compatible model ids for the Wiki ask settings form.
     */
    public function models(Request $request)
    {
        $this->authorizeAdmin();

        $endpoint = trim((string) $request->input('endpoint', ''));
        $storedEndpoint = InstanceSettings::aiEndpoint();
        $apiKey = InstanceSettings::resolveAiKeyForEndpoint(
            $endpoint,
            (string) $request->input('api_key', ''),
            $storedEndpoint
        );

        $result = WikiAsk::listModels(new CurlHttpTransport(), $endpoint, $apiKey);
        if (empty($result['ok'])) {
            $code = isset($result['error']) ? (string) $result['error'] : 'error';
            $messages = [
                'invalid_ai_endpoint' => __('AI endpoint must be an https URL with a host.'),
                'missing_ai_key' => __('Paste an AI API key first.'),
                'ai_unreachable' => __('Could not reach the AI endpoint.'),
                'ai_bad_response' => __('Could not load models.'),
            ];
            if (isset($messages[$code])) {
                $msg = $messages[$code];
            } elseif (preg_match('/^ai_http_(\d+)$/', $code, $m)) {
                $msg = str_replace(':status', $m[1], __('Could not load models (HTTP :status).'));
            } else {
                $msg = __('Could not load models.');
            }

            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => $msg,
                'error' => $code,
            ]));
        }
        if (empty($result['models'])) {
            return response()->json(TeamAccess::scrubSecrets([
                'status' => 'error',
                'msg' => __('No models returned. You can still type a model id manually.'),
                'error' => 'empty_models',
            ]));
        }

        if (InstanceSettings::sameAiEndpoint($endpoint, $storedEndpoint)) {
            InstanceSettings::saveAiModels($result['models']);
        }

        return response()->json(TeamAccess::scrubSecrets([
            'status' => 'success',
            'models' => $result['models'],
        ]));
    }

    /**
     * @return void
     */
    protected function authorizeAdmin()
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            \Helper::denyAccess();
        }
    }
}
