const fs = require('fs');
const path = require('path');

const srcDir = path.join(__dirname, '../node_modules/@lobehub/icons-static-svg/icons');
const destDir = path.join(__dirname, '../assets/logos');

if (!fs.existsSync(destDir)) {
    fs.mkdirSync(destDir, { recursive: true });
}

// Map configuration: [srcFile, destFile, replacementColor]
// If replacementColor is provided, we replace fill="currentColor" with that specific brand color.
const config = [
    ['groq.svg', 'groq.svg', '#F25C05'],
    ['together-color.svg', 'together.svg'],
    ['alibaba-color.svg', 'alibaba-cloud.svg'],
    ['moonshot.svg', 'moonshot.svg', '#FF4A00'],
    ['siliconcloud-color.svg', 'siliconflow.svg'],
    ['deepseek-color.svg', 'deepseek.svg'],
    ['xai.svg', 'xai.svg', '#000000'],
    ['openrouter.svg', 'openrouter.svg', '#000000'],
    ['mistral-color.svg', 'mistral.svg'],
    ['ollama.svg', 'ollama.svg', '#1A1A1A'],
    ['replicate.svg', 'replicate.svg', '#000000'],
    ['fal-color.svg', 'fal.svg']
];

config.forEach(([srcName, destName, color]) => {
    const srcPath = path.join(srcDir, srcName);
    const destPath = path.join(destDir, destName);

    if (!fs.existsSync(srcPath)) {
        console.warn(`Warning: Source icon ${srcName} not found.`);
        return;
    }

    let content = fs.readFileSync(srcPath, 'utf8');

    if (color) {
        content = content.replace(/fill="currentColor"/g, `fill="${color}"`);
    }

    fs.writeFileSync(destPath, content, 'utf8');
    console.log(`Copied ${srcName} -> ${destName}${color ? ` (colored ${color})` : ''}`);
});
