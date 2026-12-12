<?php

declare(strict_types=1);

namespace App\Integrations\Checks\Testers;

use App\Integrations\Checks\CheckResult;
use App\Integrations\CredentialEnvironment;
use App\Integrations\IntegrationDefinition;
use App\Services\Ai\AnthropicClaude;
use Illuminate\Http\Client\PendingRequest;

/** Claude (Anthropic API): lists the models the key can use (read-only, free). */
final class AnthropicTester extends HttpTester
{
    public function test(IntegrationDefinition $definition, CredentialEnvironment $environment, array $credentials): CheckResult
    {
        $key = $credentials['api_key'] ?? '';

        return $this->attempt(static fn (PendingRequest $request) => $request
            ->withHeaders(['x-api-key' => $key, 'anthropic-version' => AnthropicClaude::VERSION])
            ->get('https://api.anthropic.com/v1/models', ['limit' => 1]));
    }
}
