# AI Providers: OpenRouter, DeepSeek & Custom Endpoints

Expand WordPress 7.0+ native **AI Client** and **Settings → Connectors** with 13 preset AI providers and unlimited custom OpenAI-compatible endpoints.

- **Plugin Page:** [https://dresspress.app/plugins/ai-providers](https://dresspress.app/plugins/ai-providers)
- **Requires:** WordPress 7.0+ (tested up to 7.2), PHP 8.0+
- **License:** GPL-2.0-or-later

## Features

- **Native Connectors Integration:** Extends WordPress Core's **Settings → Connectors** UI directly (`wp_connectors_init`) with zero custom admin menu clutter.
- **13 Preset Providers:** OpenRouter, DeepSeek, Groq, Mistral, xAI, Together AI, Alibaba Cloud, Moonshot, SiliconFlow, Xiaomi MiMo, Ollama, Replicate, and Fal.ai.
- **Custom OpenAI-Compatible Endpoints:** Connect LM Studio, vLLM, LiteLLM, or private gateways with Base URL, live connection testing, and preferred model selection per capability.
- **Zero PHP Runtime Dependencies:** Uses WordPress Core's built-in `WordPress\AiClient\AiClient` SDK directly with no conflicting vendor packages.

## Development

```bash
pnpm install
pnpm run build      # sync brand logos and compile via @wordpress/build
pnpm run release    # build production assets and output dist/dp-ai-providers.zip
```
