const fs = require('fs');
const path = require('path');

const buildDir = path.join(__dirname, '../build');
const guard = "if ( ! defined( 'ABSPATH' ) ) {\n\texit;\n}\n";

function walk(dir) {
    if (!fs.existsSync(dir)) {
        return;
    }
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        const fullPath = path.join(dir, entry.name);
        if (entry.isDirectory()) {
            walk(fullPath);
        } else if (entry.name.endsWith('.php') && !entry.name.endsWith('.asset.php')) {
            let content = fs.readFileSync(fullPath, 'utf8');
            if (!content.includes('ABSPATH') && content.startsWith('<?php')) {
                content = content.replace(/^<\?php\s*\n/, `<?php\n${guard}\n`);
                fs.writeFileSync(fullPath, content, 'utf8');
            }
        }
    }
}

walk(buildDir);
console.log('Added ABSPATH guards to generated build PHP files.');
