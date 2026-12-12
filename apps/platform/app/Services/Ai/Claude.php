<?php

declare(strict_types=1);

namespace App\Services\Ai;

use App\Integrations\Catalogue;
use App\Integrations\Credentials\CredentialVault;
use App\Integrations\IntegrationMode;
use App\Services\Integrations\IntegrationHub;
use App\Voice\UnderstandingFactory;
use Aws\BedrockRuntime\BedrockRuntimeClient;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Client\Factory;

/**
 * Claude, as set in Settings › Integrations: on Amazon Bedrock when that
 * integration has test or live keys, otherwise straight from Anthropic's
 * API when that one does (S23.2a, ADR 0116), otherwise null (Off and the
 * Simulator use REOS's built-in fallbacks). Both serve the same Claude; the
 * choice is about where prompts go and whose bill they're on. Shared by
 * every AI writer (voice to-dos B4.3, AI lessons A7.3, contract review…).
 */
final readonly class Claude
{
    public const INTEGRATION = 'aws-bedrock-claude';

    public const ANTHROPIC = 'anthropic-claude';

    /** Used when the Anthropic integration has no model id. */
    public const DEFAULT_ANTHROPIC_MODEL = 'claude-sonnet-5-5';

    public function __construct(
        private Container $container,
        private Catalogue $catalogue,
        private IntegrationHub $hub,
        private CredentialVault $vault,
        private Factory $http,
    ) {}

    /** @return array{client: ClaudeClient, model: string}|null */
    public function client(int $timeout = 15): ?array
    {
        return $this->bedrock($timeout) ?? $this->anthropic($timeout);
    }

    /** anthropic, bedrock or null when neither is set up. */
    public function provider(): ?string
    {
        $client = $this->client();

        return $client === null ? null : $client['client']->provider();
    }

    /** @return array{client: ClaudeClient, model: string}|null */
    private function bedrock(int $timeout): ?array
    {
        $value = $this->keys(self::INTEGRATION);

        if ($value === null || $value('access_key_id') === '' || $value('secret_access_key') === '' || $value('model_id') === '') {
            return null;
        }

        $client = new BedrockRuntimeClient(array_filter([
            'region' => $value('region') !== '' ? $value('region') : 'us-east-2',
            'version' => 'latest',
            'credentials' => ['key' => $value('access_key_id'), 'secret' => $value('secret_access_key')],
            'http' => ['timeout' => $timeout, 'connect_timeout' => 5],
            'retries' => 1,
            'handler' => $this->container->bound(UnderstandingFactory::HANDLER) ? $this->container->make(UnderstandingFactory::HANDLER) : null,
        ], static fn (mixed $option): bool => $option !== null));

        return ['client' => new BedrockClaude($client), 'model' => $value('model_id')];
    }

    /** @return array{client: ClaudeClient, model: string}|null */
    private function anthropic(int $timeout): ?array
    {
        $value = $this->keys(self::ANTHROPIC);

        if ($value === null || $value('api_key') === '') {
            return null;
        }

        return [
            'client' => new AnthropicClaude($this->http, $value('api_key'), $timeout),
            'model' => $value('model_id') !== '' ? $value('model_id') : self::DEFAULT_ANTHROPIC_MODEL,
        ];
    }

    /**
     * The integration's saved keys when it runs with test or live keys.
     *
     * @return (\Closure(string): string)|null
     */
    private function keys(string $integration): ?\Closure
    {
        $definition = $this->catalogue->find($integration);
        $mode = $definition === null ? IntegrationMode::Off : $this->hub->status($definition)->effectiveMode();
        $environment = $mode->environment();

        if ($environment === null) {
            return null;
        }

        $keys = $this->vault->get($integration, $environment);

        return static fn (string $key): string => is_string($keys[$key] ?? null) ? trim($keys[$key]) : '';
    }

    /**
     * The input Claude gave the forced tool, or null when it answered without it.
     *
     * @param  array<array-key, mixed>|\ArrayAccess<array-key, mixed>  $result
     * @return array<array-key, mixed>|null
     */
    public static function toolInput(mixed $result, string $tool): ?array
    {
        $output = $result['output'] ?? null;
        $message = is_array($output) ? ($output['message'] ?? null) : null;
        $content = is_array($message) ? ($message['content'] ?? null) : null;

        foreach (is_array($content) ? $content : [] as $block) {
            $use = is_array($block) ? ($block['toolUse'] ?? null) : null;

            if (is_array($use) && ($use['name'] ?? null) === $tool && is_array($use['input'] ?? null)) {
                return $use['input'];
            }
        }

        return null;
    }
}
