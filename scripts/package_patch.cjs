const fs = require('fs');
const path = require('path');
const cp = require('child_process');

const targetZip = path.resolve('deploy_packages/safi_arabic_pdf_clean_print_patch.zip');
const tempDir = path.resolve('temp_patch');

if (fs.existsSync(tempDir)) fs.rmSync(tempDir, { recursive: true, force: true });
fs.mkdirSync(path.join(tempDir, 'app/Http/Controllers'), { recursive: true });
fs.mkdirSync(path.join(tempDir, 'resources/views/reports'), { recursive: true });
fs.mkdirSync(path.join(tempDir, 'public/css'), { recursive: true });

fs.copyFileSync('app/Http/Controllers/ReportController.php', path.join(tempDir, 'app/Http/Controllers/ReportController.php'));
fs.copyFileSync('resources/views/reports/daily.blade.php', path.join(tempDir, 'resources/views/reports/daily.blade.php'));
fs.copyFileSync('resources/views/reports/monthly.blade.php', path.join(tempDir, 'resources/views/reports/monthly.blade.php'));
fs.copyFileSync('resources/views/reports/yearly.blade.php', path.join(tempDir, 'resources/views/reports/yearly.blade.php'));
fs.copyFileSync('resources/views/reports/pdf.blade.php', path.join(tempDir, 'resources/views/reports/pdf.blade.php'));
fs.copyFileSync('public/css/faceattend.css', path.join(tempDir, 'public/css/faceattend.css'));

cp.execSync('powershell -Command "Compress-Archive -Path temp_patch/* -DestinationPath deploy_packages/safi_arabic_pdf_clean_print_patch.zip -Force"');
fs.rmSync(tempDir, { recursive: true, force: true });
console.log('Zip created, size:', fs.statSync(targetZip).size);
