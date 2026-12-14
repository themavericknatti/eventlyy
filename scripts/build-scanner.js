const fs = require('node:fs');
const path = require('node:path');
const esbuild = require('esbuild');

const root = path.join(__dirname, '..');
const outputFile = path.join(root, 'public', 'assets', 'js', 'zxing-browser.min.js');
const licenseFile = outputFile + '.LEGAL.txt';
const packageLicenses = ['@zxing/browser', '@zxing/library'];

async function build() {
    await esbuild.build({
        entryPoints: [path.join(root, 'resources', 'js', 'zxing-browser.js')],
        bundle: true,
        minify: true,
        format: 'iife',
        outfile: outputFile,
        legalComments: 'none'
    });

    const notices = packageLicenses.map((packageName) => {
        const licensePath = path.join(root, 'node_modules', packageName, 'LICENSE');
        return packageName + '\n' + fs.readFileSync(licensePath, 'utf8').trim();
    });
    fs.writeFileSync(licenseFile, notices.join('\n\n'), 'utf8');
}

build().catch((error) => {
    console.error('Failed to build the local QR scanner asset:', error);
    process.exitCode = 1;
});
