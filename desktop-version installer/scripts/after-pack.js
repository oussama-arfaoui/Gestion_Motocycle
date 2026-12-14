const path = require('path');
const fs = require('fs');
const { execFileSync } = require('child_process');

exports.default = async function afterPack(context) {
    if (context.electronPlatformName !== 'win32') return;

    const rcedit = path.join(__dirname, 'rcedit-x64.exe');
    const exePath = path.join(context.appOutDir, 'Motonardo.exe');
    const iconPath = path.join(__dirname, '..', 'assets', 'icon.ico');

    if (!fs.existsSync(rcedit) || !fs.existsSync(exePath) || !fs.existsSync(iconPath)) {
        console.log('afterPack: skipping rcedit (file missing)');
        return;
    }

    console.log('afterPack: embedding orange Mobi-Nardo icon into Motonardo.exe...');
    execFileSync(rcedit, [
        exePath,
        '--set-icon', iconPath,
        '--set-version-string', 'ProductName', 'Motonardo',
        '--set-version-string', 'FileDescription', 'Motonardo Gestion Desktop',
        '--set-version-string', 'CompanyName', 'Mobi-Nardo',
        '--set-version-string', 'LegalCopyright', 'Copyright © 2026 Mobi-Nardo',
    ], { stdio: 'inherit' });
};
