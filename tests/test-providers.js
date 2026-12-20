#!/usr/bin/env node

/**
 * Automate AI Providers Integration Testing Tool.
 * 
 * Usage:
 *   pnpm test:ai                - Run smoke tests on all defined providers
 *   pnpm test:ai <provider>     - Run test on a specific provider (e.g. xiaomi)
 *   pnpm test:ai <provider> <model> - Run test specifying a model
 * 
 * Options:
 *   --prompt="your question"    - Custom prompt to use
 */

const { execSync } = require('child_process');
const path = require('path');

// CLI colors using native ANSI escape codes (Zero dependencies!)
const colors = {
    reset: '\x1b[0m',
    green: '\x1b[32m',
    red: '\x1b[31m',
    cyan: '\x1b[36m',
    yellow: '\x1b[33m',
    dim: '\x1b[2m',
    bold: '\x1b[1m',
    bgPass: '\x1b[42m\x1b[30m',
    bgFail: '\x1b[41m\x1b[37m'
};

// Registered presets & standard models to test
const PROVIDER_PRESETS = {
    xiaomi: {
        name: 'Xiaomi MiMo',
        defaultModel: 'mimo-v2-flash',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    deepseek: {
        name: 'DeepSeek',
        defaultModel: 'deepseek-chat',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    xai: {
        name: 'xAI Grok',
        defaultModel: 'grok-2-1212',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    mistral: {
        name: 'Mistral AI',
        defaultModel: 'open-mistral-nemo',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    openrouter: {
        name: 'OpenRouter',
        defaultModel: 'google/gemini-2.5-pro',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    ollama: {
        name: 'Ollama (Local)',
        defaultModel: 'llama3',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    groq: {
        name: 'Groq',
        defaultModel: 'llama-3.3-70b-versatile',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    together: {
        name: 'Together',
        defaultModel: 'meta-llama/Llama-3-8b-chat-hf',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    'alibaba-cloud': {
        name: 'Alibaba Cloud',
        defaultModel: 'qwen-turbo',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    moonshot: {
        name: 'Moonshot',
        defaultModel: 'moonshot-v1-8k',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    siliconflow: {
        name: 'SiliconFlow',
        defaultModel: 'Qwen/Qwen2.5-7B-Instruct',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    replicate: {
        name: 'Replicate',
        defaultModel: 'black-forest-labs/flux-schnell',
        testPrompt: 'Explain gravity in one short sentence.'
    },
    fal: {
        name: 'Fal.ai',
        defaultModel: 'fal-ai/flux/schnell',
        testPrompt: 'Explain gravity in one short sentence.'
    }
};

// Studio CLI binary path (override via WP_STUDIO_BIN / WP_STUDIO_SITE_PATH env vars)
const STUDIO_PATH = process.env.WP_STUDIO_BIN || 'studio';

function logHeader(msg) {
    console.log(`\n${colors.bold}${colors.cyan}=== ${msg} ===${colors.reset}`);
}

function runWpCli(args) {
    const cmd = `"${STUDIO_PATH}" wp ${args}`;
    const wpStudioSitePath = process.env.WP_STUDIO_SITE_PATH || '';
    if (!wpStudioSitePath) {
        return {
            success: false,
            stdout: '',
            stderr: 'Set WP_STUDIO_SITE_PATH to your local WordPress site directory.'
        };
    }
    try {
        const output = execSync(cmd, { 
            stdio: 'pipe', 
            encoding: 'utf-8',
            cwd: wpStudioSitePath
        });
        return { success: true, stdout: output.trim() };
    } catch (error) {
        const stdout = error.stdout ? error.stdout.toString().trim() : '';
        const stderr = error.stderr ? error.stderr.toString().trim() : '';
        return { 
            success: false, 
            stdout: stdout,
            stderr: stderr || error.message 
        };
    }
}

function testSingleProvider(slug, modelOverride = null, promptOverride = null) {
    const preset = PROVIDER_PRESETS[slug] || {
        name: slug.toUpperCase(),
        defaultModel: 'default',
        testPrompt: 'Hello'
    };

    const isDynamic = !modelOverride;
    const modelLabel = isDynamic ? '[Dynamic Discovery]' : modelOverride;
    const prompt = promptOverride || preset.testPrompt;

    console.log(`\n${colors.bold}[ TESTING ]${colors.reset} ${preset.name} (${colors.dim}Slug: ${slug}${colors.reset})`);
    console.log(`  ${colors.dim}Model  :${colors.reset} ${modelLabel}`);
    console.log(`  ${colors.dim}Prompt :${colors.reset} "${prompt}"`);

    // Map slug to class name
    const classNameMap = {
        xiaomi: 'XiaomiProvider',
        deepseek: 'DeepSeekProvider',
        xai: 'XaiProvider',
        mistral: 'MistralProvider',
        openrouter: 'OpenRouterProvider',
        ollama: 'OllamaProvider',
        groq: 'GroqProvider',
        together: 'TogetherProvider',
        'alibaba-cloud': 'AlibabaCloudProvider',
        moonshot: 'MoonshotProvider',
        siliconflow: 'SiliconFlowProvider',
        replicate: 'ReplicateProvider',
        fal: 'FalProvider'
    };

    const providerClassName = classNameMap[slug] || (slug.charAt(0).toUpperCase() + slug.slice(1) + 'Provider');
    const folderName = providerClassName.replace('Provider', '');
    const fullClassName = `DressPress\\AiProviders\\Providers\\${folderName}\\${providerClassName}`;

    // Build bulletproof raw PHP execution code to test using direct SDK calls
    const phpCode = `
        if (!class_exists('${fullClassName}')) {
            echo 'ERROR: Class ${fullClassName} not found.';
            exit(1);
        }
        \\$registry = \\\\DressPress\\\\AiProviders\\\\Core\\\\Plugin::getRegistry();
        try {
            \\$providerClass = '${fullClassName}';
            
            /* Register dynamically for the test if it is not registered in the system */
            if (!in_array('${slug}', \\$registry->getRegisteredProviderIds(), true)) {
                \\$registry->registerProvider(\\$providerClass);
            }

            \\$modelId = '${modelOverride || ''}';
            if (empty(\\$modelId)) {
                \\$dir = \\$providerClass::modelMetadataDirectory();
                if (\\$dir instanceof \\\\WordPress\\\\AiClient\\\\Providers\\\\Http\\\\Contracts\\\\WithHttpTransporterInterface) {
                    \\$dir->setHttpTransporter(\\$registry->getHttpTransporter());
                }
                if (\\$dir instanceof \\\\WordPress\\\\AiClient\\\\Providers\\\\Http\\\\Contracts\\\\WithRequestAuthenticationInterface) {
                    \\$auth = \\$registry->getProviderRequestAuthentication(\\$providerClass);
                    if (\\$auth === null) {
                        throw new \\\\Exception('API key or credentials not configured for this provider.');
                    }
                    \\$dir->setRequestAuthentication(\\$auth);
                }
                \\$models = \\$dir->listModelMetadata();
                if (empty(\\$models)) {
                    throw new \\\\Exception('No models discovered dynamically.');
                }
                \\$modelId = \\$models[0]->getId();
            }
            \\$model = \\$registry->getProviderModel('${slug}', \\$modelId);
            \\$response = \\\\WordPress\\\\AiClient\\\\AiClient::generateTextResult('${prompt.replace(/'/g, "\\'")}', \\$model);
            echo 'Discovered Model: ' . \\$modelId . PHP_EOL . \\$response->toText();
        } catch (\\\\Throwable \\$e) {
            echo 'ERROR: ' . \\$e->getMessage();
            exit(1);
        }
    `;

    // Compact the PHP code to a single line for CLI execution
    const compactedPhp = phpCode.replace(/\s+/g, ' ').trim();
    const cliArgs = `eval "${compactedPhp.replace(/"/g, '\\"')}"`;
    
    const startTime = Date.now();
    const result = runWpCli(cliArgs);
    const duration = ((Date.now() - startTime) / 1000).toFixed(2);

    if (result.success && result.stdout && !result.stdout.startsWith('ERROR:')) {
        console.log(`  ${colors.green}✓ PASS${colors.reset} (${duration}s)`);
        console.log(`  ${colors.dim}Response:${colors.reset}\n----------------------------------------\n${result.stdout}\n----------------------------------------`);
        return { slug, success: true, duration, response: result.stdout };
    } else {
        const errorMsg = (result.stdout && result.stdout.startsWith('ERROR:')) 
            ? result.stdout.replace('ERROR:', '').trim() 
            : (result.stderr || 'Unknown error');
        console.log(`  ${colors.red}✗ FAIL${colors.reset} (${duration}s)`);
        console.log(`  ${colors.red}Error :${colors.reset} ${errorMsg}`);
        return { slug, success: false, duration, error: errorMsg };
    }
}

// Parse Command Line Arguments
const args = process.argv.slice(2);
const helpArgs = args.filter(a => a === '--help' || a === '-h');

if (helpArgs.length > 0) {
    console.log(`
${colors.bold}AI Providers Test CLI Tool${colors.reset}
--------------------------
Run isolated integrations tests without changing configuration keys manually.

${colors.bold}Commands:${colors.reset}
  pnpm test:ai                      Run tests on ALL registered providers
  pnpm test:ai <slug>               Run test on a specific provider (e.g. xiaomi, deepseek)
  pnpm test:ai <slug> <model>       Override model for the provider
  
${colors.bold}Options:${colors.reset}
  --prompt="your prompt"            Override prompt used for testing
`);
    process.exit(0);
}

// Find custom prompt option
let customPrompt = null;
const promptArgIdx = args.findIndex(a => a.startsWith('--prompt='));
if (promptArgIdx !== -1) {
    customPrompt = args[promptArgIdx].split('=')[1];
    args.splice(promptArgIdx, 1);
}

const targetSlug = args[0] ? args[0].toLowerCase() : null;
const targetModel = args[1] || null;

logHeader('AI PROVIDERS SYSTEM TEST RUNNER');

// Check if studio exists
try {
    execSync(`which "${STUDIO_PATH}"`, { stdio: 'ignore' });
} catch (e) {
    console.error(`${colors.red}❌ Error: WordPress Studio CLI ("${STUDIO_PATH}") not found. Make sure Studio is installed and running.${colors.reset}`);
    process.exit(1);
}

const results = [];

try {
    if (targetSlug) {
        // 1. Single Provider Mode
        const report = testSingleProvider(targetSlug, targetModel, customPrompt);
        results.push(report);
    } else {
        // 2. Full Smoke Test Mode
        console.log(`${colors.dim}No provider specified. Running full smoke tests on all defined providers...${colors.reset}`);
        
        // Check registered providers first
        const listResult = runWpCli('ai list-providers --format=json');
        let activeProviders = Object.keys(PROVIDER_PRESETS);

        if (listResult.success) {
            try {
                const list = JSON.parse(listResult.stdout);
                const registeredIds = list.map(p => p.id);
                // Only test providers that are actually registered inside WP AI Client
                activeProviders = activeProviders.filter(p => registeredIds.includes(p));
            } catch (e) {
                // Fallback to testing all predefined
            }
        }

        console.log(`${colors.bold}Providers to test:${colors.reset} ${activeProviders.join(', ')}`);

        for (const slug of activeProviders) {
            const report = testSingleProvider(slug, null, customPrompt);
            results.push(report);
        }
    }
} catch (e) {
    console.error(e);
}

// Final Summary Report
logHeader('TEST RUNNER SUMMARY');
console.log('');

let passCount = 0;
let failCount = 0;

results.forEach(r => {
    const preset = PROVIDER_PRESETS[r.slug] || { name: r.slug.toUpperCase() };
    if (r.success) {
        passCount++;
        console.log(`  ${colors.bgPass} PASS ${colors.reset} ${colors.bold}${preset.name}${colors.reset} (${colors.dim}${r.slug}${colors.reset}) - Taken ${r.duration}s`);
    } else {
        failCount++;
        console.log(`  ${colors.bgFail} FAIL ${colors.reset} ${colors.bold}${preset.name}${colors.reset} (${colors.dim}${r.slug}${colors.reset}) - Taken ${r.duration}s`);
    }
});

console.log(`\n${colors.bold}Total Results:${colors.reset} ${colors.green}${passCount} Passed${colors.reset}, ${colors.red}${failCount} Failed${colors.reset}\n`);

if (failCount > 0) {
    process.exit(1);
}
process.exit(0);
