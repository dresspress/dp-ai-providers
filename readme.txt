=== AI Providers: OpenRouter, DeepSeek & Custom Endpoints ===
Contributors: dresspress
Tags: ai, connectors, openrouter, deepseek, ollama
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://spdx.org/licenses/GPL-2.0-or-later.html

Expand WordPress 7.0+ native AI Client & Connectors with 13 preset AI providers and up to 10 custom OpenAI-compatible endpoints.

== Description ==

**AI Providers** extends the native WordPress AI Client and **Settings → Connectors** screen introduced in WordPress 7.0+ with one-click preset AI providers and custom OpenAI-compatible endpoints — with zero duplicate settings pages and zero vendor lock-in.

Any plugin or theme using WordPress Core's AI Client (`wp_ai_client_prompt()` and `WordPress\AiClient\AiClient`) automatically discovers and uses the providers you enable here.

= 13 Built-in Preset Providers =

Enable only the providers you need directly from **Settings → Connectors → More AI Providers**:

* **OpenRouter** (text & image generation across 100+ models)
* **DeepSeek**
* **Groq**
* **Mistral**
* **xAI (Grok)**
* **Together AI**
* **Alibaba Cloud (Qwen / DashScope)**
* **Moonshot (Kimi)**
* **SiliconFlow**
* **Xiaomi MiMo**
* **Ollama** (local & self-hosted models)
* **Replicate** (image generation)
* **Fal.ai** (image generation)

= Custom OpenAI-Compatible Endpoints =

Connect any self-hosted or third-party OpenAI-compatible API (such as **LM Studio**, **vLLM**, **LocalAI**, **LiteLLM**, or private gateways):

* Configure custom Base URL, API Key, and optional credentials link
* Built-in **Test Connection** verification before saving
* Preferred model selection per capability (text generation / image generation)

= Built for WordPress 7.0+ Core =

* Integrates directly into **Settings → Connectors** (`wp_connectors_init`)
* Registers cleanly with Core's `WordPress\AiClient\AiClient::defaultRegistry()`
* Zero external PHP vendor bloat — relies on WordPress Core's native AI Client SDK
* Official OpenAI, Anthropic, and Google connectors continue to work natively alongside this plugin

== Installation ==

1. Upload the `dp-ai-providers` folder to `/wp-content/plugins/`, or install the plugin directly through the WordPress Plugins screen.
2. Activate **AI Providers**.
3. Go to **Settings → Connectors** in your WordPress admin.
4. Click **Set up** on **More AI Providers** to enable preset providers or add custom OpenAI-compatible endpoints.
5. Enter your API key on each enabled provider card to connect it to WordPress AI Client.

== Frequently Asked Questions ==

= Does this plugin require WordPress 7.0 or higher? =

Yes. It builds directly on the native WordPress AI Client and Connectors API introduced in WordPress 7.0.

= Does it work with local models like Ollama or LM Studio? =

Yes. Enable the built-in **Ollama** preset or add a custom OpenAI-compatible endpoint pointing to your local server URL (for example `http://localhost:11434/v1`).

= Where are my API keys stored? =

API keys are stored in standard WordPress connector options (`connectors_ai_*_api_key`) via the WordPress Settings API, and are only manageable by administrators with the `manage_options` capability.

= Does this plugin conflict with the official OpenAI, Anthropic, or Google provider plugins? =

No. Those three providers remain managed by WordPress Core and their official WordPress.org plugins. AI Providers focuses on expanding the ecosystem with additional cloud, local, and custom OpenAI-compatible providers.

== Changelog ==

= 1.0.1 =
* Fixed infinite recursion in store subscription when adding custom providers.
* Fixed missing `sprintf` import causing an error when deleting custom providers.
* Added live Test Connection verification with optional unsaved test API key in the Add/Edit Custom Provider drawer.
* Enforced required, valid, and unique slug validation, auto-slug generation, inline delete confirmation, and the 10 custom provider limit.
* Fixed `credentialsUrl` mapping on custom provider metadata to use `api_key_url` instead of `base_url`.
* Added `uninstall.php` to clean up options and transients on uninstall.
* Root-anchored `.distignore` so `build/scripts/registry.php` is included in release zips.
* Reset cached model lists when credentials change and improved preset toggle accessibility.

= 1.0.0 =
* Initial release on WordPress 7.0–7.2.
* Added 13 preset AI providers (OpenRouter, DeepSeek, Groq, Mistral, xAI, Together, Alibaba Cloud, Moonshot, SiliconFlow, Xiaomi, Ollama, Replicate, Fal.ai).
* Added up to 10 custom OpenAI-compatible endpoint management with live connection testing and preferred model selection inside Settings → Connectors.
