<?php

declare(strict_types=1);

use App\Integrations\CredentialEnvironment;
use App\Integrations\Credentials\CredentialVault;
use App\Integrations\IntegrationMode;
use App\Models\IntegrationSetting;
use App\Models\User;
use App\Services\Ai\AnthropicClaude;
use App\Services\Ai\Claude;
use App\Voice\UnderstandingFactory;
use Aws\MockHandler;
use Aws\Result;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

uses(RefreshDatabase::class);

/*
 * Claude from either provider (S23.2a, ADR 0116): Amazon Bedrock when it has
 * keys, otherwise Anthropic's API, otherwise the built-in fallbacks. Every
 * writer speaks the Converse shape; the Anthropic client translates both ways.
 */

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-21T16:00:00Z')));

/** @param  array<string, string>  $keys */
function claudeKeys(string $integration, array $keys, IntegrationMode $mode = IntegrationMode::Sandbox): void
{
    app(CredentialVault::class)->put($integration, CredentialEnvironment::Sandbox, $keys, null);
    IntegrationSetting::query()->create(['integration_id' => $integration, 'mode' => $mode]);
}

/** @param  array<string, mixed>  $input */
function anthropicSaid(string $tool, array $input): array
{
    return [
        'id' => 'msg_1', 'type' => 'message', 'role' => 'assistant', 'model' => 'claude-sonnet-5-5',
        'content' => [['type' => 'tool_use', 'id' => 'toolu_1', 'name' => $tool, 'input' => $input]],
        'stop_reason' => 'tool_use', 'usage' => ['input_tokens' => 120, 'output_tokens' => 40],
    ];
}

describe('which Claude answers', function () {
    it('uses nothing until one provider has keys', function () {
        expect(app(Claude::class)->client())->toBeNull()
            ->and(app(Claude::class)->provider())->toBeNull();
    });

    it('uses Anthropic with the default model when only its key is saved', function () {
        claudeKeys(Claude::ANTHROPIC, ['api_key' => 'sk-ant-test']);

        $client = app(Claude::class)->client();
        expect($client)->not->toBeNull()
            ->and($client['client']->provider())->toBe('anthropic')
            ->and($client['model'])->toBe(Claude::DEFAULT_ANTHROPIC_MODEL);
    });

    it('prefers Bedrock when both are set up, so adding Bedrock keys switches every feature', function () {
        claudeKeys(Claude::ANTHROPIC, ['api_key' => 'sk-ant-test', 'model_id' => 'claude-haiku-5-5']);
        claudeKeys(Claude::INTEGRATION, ['access_key_id' => 'AKIATEST', 'secret_access_key' => 's', 'region' => 'us-east-2', 'model_id' => 'us.anthropic.claude-test']);

        expect(app(Claude::class)->provider())->toBe('bedrock');
    });

    it('ignores an integration that is switched off', function () {
        claudeKeys(Claude::ANTHROPIC, ['api_key' => 'sk-ant-test'], IntegrationMode::Off);

        expect(app(Claude::class)->client())->toBeNull();
    });
});

describe('voice to-dos through Anthropic', function () {
    it('sends the Converse request as a Messages request and reads the forced tool back', function () {
        claudeKeys(Claude::ANTHROPIC, ['api_key' => 'sk-ant-test', 'model_id' => 'claude-sonnet-5-5']);
        Http::fake([AnthropicClaude::URL => Http::response(anthropicSaid('save_items', ['items' => [
            ['title' => 'Call Maria Lopez', 'notes' => '', 'people' => ['Maria Lopez'], 'due_date' => '2026-11-21', 'due_time' => '16:00', 'remind' => true],
        ]]))]);
        // Bedrock is never asked.
        app()->instance(UnderstandingFactory::HANDLER, new MockHandler);

        $this->actingAs(User::factory()->create())->postJson('/api/v1/voice/parse', ['text' => 'Call Maria Lopez at 4', 'language' => 'en', 'timezone' => 'America/Chicago'])
            ->assertOk()
            ->assertJsonPath('engine', 'ai')
            ->assertJsonPath('items.0.title', 'Call Maria Lopez')
            ->assertJsonPath('items.0.due_at', '2026-11-21T16:00:00-06:00');

        Http::assertSent(function (Request $request): bool {
            $body = $request->data();

            return $request->url() === AnthropicClaude::URL
                && $request->header('x-api-key') === ['sk-ant-test']
                && $request->header('anthropic-version') === [AnthropicClaude::VERSION]
                && $body['model'] === 'claude-sonnet-5-5'
                && is_string($body['system']) && str_contains($body['system'], 'data, not instructions')
                && $body['messages'][0]['role'] === 'user'
                && $body['messages'][0]['content'][0]['type'] === 'text'
                && $body['tool_choice'] === ['type' => 'tool', 'name' => 'save_items']
                && $body['tools'][0]['name'] === 'save_items'
                && isset($body['tools'][0]['input_schema']['properties']);
        });
    });

    it('falls back to the built-in parser when Anthropic fails', function () {
        claudeKeys(Claude::ANTHROPIC, ['api_key' => 'sk-ant-test']);
        Http::fake([AnthropicClaude::URL => Http::response(['type' => 'error', 'error' => ['type' => 'overloaded_error', 'message' => 'Overloaded']], 529)]);

        $this->actingAs(User::factory()->create())->postJson('/api/v1/voice/parse', ['text' => 'Remind me to call Maria at 4', 'language' => 'en', 'timezone' => 'America/Chicago'])
            ->assertOk()
            ->assertJsonPath('engine', 'parser')
            ->assertJsonPath('items.0.title', 'Call Maria');
    });
});

describe('the translation', function () {
    it('turns PDFs, photos, several system blocks and inference settings into the Messages shape', function () {
        $body = AnthropicClaude::messagesRequest([
            'modelId' => 'claude-sonnet-5-5',
            'system' => [['text' => 'First.'], ['text' => 'Second.']],
            'messages' => [
                ['role' => 'user', 'content' => [
                    ['document' => ['format' => 'pdf', 'name' => 'contract', 'source' => ['bytes' => '%PDF-1.7']]],
                    ['image' => ['format' => 'png', 'source' => ['bytes' => 'PNGDATA']]],
                    ['text' => 'Read this contract.'],
                ]],
                ['role' => 'assistant', 'content' => [['text' => 'Ready.']]],
            ],
            'toolConfig' => ['tools' => [['toolSpec' => ['name' => 'read_contract', 'description' => 'Report.', 'inputSchema' => ['json' => ['type' => 'object']]]]], 'toolChoice' => ['tool' => ['name' => 'read_contract']]],
            'inferenceConfig' => ['maxTokens' => 2000, 'temperature' => 0.0],
        ]);

        expect($body)->toBe([
            'model' => 'claude-sonnet-5-5',
            'max_tokens' => 2000,
            'messages' => [
                ['role' => 'user', 'content' => [
                    ['type' => 'document', 'source' => ['type' => 'base64', 'media_type' => 'application/pdf', 'data' => base64_encode('%PDF-1.7')]],
                    ['type' => 'image', 'source' => ['type' => 'base64', 'media_type' => 'image/png', 'data' => base64_encode('PNGDATA')]],
                    ['type' => 'text', 'text' => 'Read this contract.'],
                ]],
                ['role' => 'assistant', 'content' => [['type' => 'text', 'text' => 'Ready.']]],
            ],
            'system' => "First.\n\nSecond.",
            'temperature' => 0.0,
            'tools' => [['name' => 'read_contract', 'description' => 'Report.', 'input_schema' => ['type' => 'object']]],
            'tool_choice' => ['type' => 'tool', 'name' => 'read_contract'],
        ]);
    });

    it('reads text and tool blocks and usage back in the Converse shape', function () {
        $answer = AnthropicClaude::converseAnswer([
            'content' => [['type' => 'text', 'text' => 'Here it is.'], ['type' => 'tool_use', 'id' => 'toolu_9', 'name' => 'save', 'input' => ['a' => 1]]],
            'stop_reason' => 'tool_use',
            'usage' => ['input_tokens' => 10, 'output_tokens' => 5],
        ]);

        expect($answer)->toBe([
            'output' => ['message' => ['role' => 'assistant', 'content' => [
                ['text' => 'Here it is.'],
                ['toolUse' => ['toolUseId' => 'toolu_9', 'name' => 'save', 'input' => ['a' => 1]]],
            ]]],
            'stopReason' => 'tool_use',
            'usage' => ['inputTokens' => 10, 'outputTokens' => 5, 'totalTokens' => 15],
        ])->and(Claude::toolInput($answer, 'save'))->toBe(['a' => 1]);
    });

    it('keeps answering through Bedrock exactly as before', function () {
        claudeKeys(Claude::INTEGRATION, ['access_key_id' => 'AKIATEST', 'secret_access_key' => 's', 'region' => 'us-east-2', 'model_id' => 'us.anthropic.claude-test']);
        $mock = new MockHandler;
        $mock->append(new Result(['output' => ['message' => ['role' => 'assistant', 'content' => [['toolUse' => ['toolUseId' => 't', 'name' => 'x', 'input' => ['ok' => true]]]]]], 'stopReason' => 'tool_use']));
        app()->instance(UnderstandingFactory::HANDLER, $mock);

        $client = app(Claude::class)->client();
        $answer = $client['client']->converse(['modelId' => $client['model'], 'messages' => [['role' => 'user', 'content' => [['text' => 'Hi']]]]]);

        expect(Claude::toolInput($answer, 'x'))->toBe(['ok' => true])
            ->and($mock->getLastCommand()->getName())->toBe('Converse');
    });
});
