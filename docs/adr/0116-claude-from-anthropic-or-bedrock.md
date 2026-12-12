# ADR 0116: Claude comes from Amazon Bedrock or straight from Anthropic, chosen in Settings › Integrations

- Status: Accepted
- Date: 2026-12-12

## Context

Every AI feature (voice to-dos, AI lessons, Ask, contract review, role-play, the studio and the rest) called Claude through Amazon Bedrock. Bedrock was chosen in November because REOS would be hosted on AWS: one vendor and one bill, prompts kept inside the AWS account, and access controlled with AWS permissions.

The preview runs on DigitalOcean, and AWS setup was deliberately left until the end. Without Bedrock keys every AI feature showed its built-in stand-in, so the Nelle demo couldn't show real AI. Hosting and the AI provider are separate choices: the app can call Anthropic's API from any host.

## Decision

- A `ClaudeClient` interface with two implementations: `BedrockClaude` (Converse API, unchanged) and `AnthropicClaude` (Anthropic's Messages API).
- Every writer keeps the Converse request shape. `AnthropicClaude` translates the request (system, text, PDF and image blocks, tools with a forced tool choice, inference settings) and the answer (text and `toolUse` blocks, usage) both ways, so no writer knows which provider served it.
- `App\Services\Ai\Claude` (was `Bedrock`) picks the provider: **Bedrock when "Claude on Amazon Bedrock" has test or live keys, otherwise "Claude (Anthropic API)" when that has keys, otherwise null** (the built-in fallbacks run). Adding Bedrock keys later moves every feature to Bedrock without a code change; turning it off falls back to Anthropic.
- The Anthropic integration has an API key and a model id (default `claude-sonnet-5-5`), and Test connection lists models (read-only).
- Embeddings stay on Amazon Titan. Anthropic has no embeddings model, so without Bedrock the knowledge base searches by keyword, as before.

## Consequences

- The privacy notice and the "AI help with your own data" consent now say Claude may be served by Anthropic directly or through Bedrock, never used for training. Through Anthropic, inputs and outputs are deleted within 30 days unless a zero-data-retention agreement is signed; Bedrock doesn't store them. Both versions are dated 2026-12-12.
- An association's security review may require data to stay in AWS. The answer is to add Bedrock keys; nothing else changes.
- The two providers can differ in model availability and limits. The model id is set per integration.

## Alternatives considered

- **Bedrock only (status quo).** Needs an AWS account before any demo can show AI.
- **Anthropic only.** Gives up the "data stays in AWS" option that some customers will ask for.
- **Rewrite every writer to the Messages API.** That's 20 files of churn for no behavior change; translating in one class is smaller and keeps Bedrock untouched.
