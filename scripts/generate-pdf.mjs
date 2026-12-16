import puppeteer from 'puppeteer-core';
import fs from 'fs';

const htmlPath = process.argv[2];
const outputPath = process.argv[3];

if (!htmlPath || !outputPath) {
    console.error('Usage: node scripts/generate-pdf.mjs <htmlPath> <outputPath>');
    process.exit(1);
}

const possibleBrowsers = [
    'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
    'C:\\Users\\user\\AppData\\Local\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
    'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
    'C:\\Program Files\\BraveSoftware\\Brave-Browser\\Application\\brave.exe',
];

const executablePath = possibleBrowsers.find(p => fs.existsSync(p));

if (!executablePath) {
    console.error('No suitable Chromium-based browser executable found.');
    process.exit(2);
}

(async () => {
    const browser = await puppeteer.launch({
        executablePath,
        headless: 'new',
        args: [
            '--no-sandbox',
            '--disable-setuid-sandbox',
            '--disable-dev-shm-usage',
            '--disable-gpu',
            '--font-render-hinting=max',
        ]
    });

    try {
        const page = await browser.newPage();
        const htmlContent = fs.readFileSync(htmlPath, 'utf8');

        await page.setContent(htmlContent, {
            waitUntil: ['load', 'networkidle0'],
            timeout: 30000
        });

        // Ensure fonts are loaded
        await page.evaluateHandle('document.fonts.ready');

        await page.pdf({
            path: outputPath,
            format: 'A4',
            landscape: true,
            printBackground: true,
            margin: {
                top: '8mm',
                bottom: '10mm',
                left: '10mm',
                right: '10mm'
            },
            preferCSSPageSize: true
        });

        console.log('PDF_GENERATED_SUCCESSFULLY');
    } finally {
        await browser.close();
    }
})();
