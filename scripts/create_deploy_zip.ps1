# create_deploy_zip.ps1
$ErrorActionPreference = "Stop"

$root = $PSScriptRoot | Split-Path -Parent
$timestamp = Get-Date -Format "yyyyMMddHHmmss"
$staging = Join-Path $root "deploy_staging_$timestamp"
$outDir = Join-Path $root "deploy_packages"
$zipPath = Join-Path $outDir "safi_deploy_v2.zip"

Write-Host "Creating staging directory at: $staging"
New-Item -ItemType Directory -Path $staging -Force | Out-Null

if (-not (Test-Path $outDir)) {
    New-Item -ItemType Directory -Path $outDir -Force | Out-Null
}

$copyDirs = @("app", "bootstrap", "config", "database", "lang", "public", "resources", "routes", "vendor")
foreach ($dir in $copyDirs) {
    $src = Join-Path $root $dir
    if (Test-Path $src) {
        Write-Host "Copying directory $dir..."
        robocopy $src (Join-Path $staging $dir) /E /XD .git node_modules /XF .DS_Store /R:1 /W:1 /NFL /NDL /NP | Out-Null
    }
}

$copyFiles = @("artisan", "composer.json", "composer.lock")
foreach ($f in $copyFiles) {
    $src = Join-Path $root $f
    if (Test-Path $src) {
        Copy-Item -Path $src -Destination (Join-Path $staging $f) -Force
    }
}

# Copy .env.production as .env
$envProd = Join-Path $root ".env.production"
if (Test-Path $envProd) {
    Copy-Item -Path $envProd -Destination (Join-Path $staging ".env") -Force
}

# Create storage skeleton
$storageDirs = @(
    "storage/app/public",
    "storage/framework/cache/data",
    "storage/framework/sessions",
    "storage/framework/views",
    "storage/logs"
)
foreach ($sd in $storageDirs) {
    $fullPath = Join-Path $staging $sd
    New-Item -ItemType Directory -Path $fullPath -Force | Out-Null
    Set-Content -Path (Join-Path $fullPath ".gitignore") -Value "*`n!.gitignore" -NoNewline
}

# Create root .htaccess to forward requests cleanly to public/ and force HTTPS
$rootHtaccess = @"
<IfModule mod_rewrite.c>
    RewriteEngine On

    # Force HTTPS
    RewriteCond %{HTTPS} off
    RewriteRule ^(.*)$ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]

    # Rewrite all requests to public/
    RewriteCond %{REQUEST_URI} !^/public/
    RewriteRule ^(.*)$ public/`$1 [L]
</IfModule>
"@
Set-Content -Path (Join-Path $staging ".htaccess") -Value $rootHtaccess

# Also copy sql file to deploy_packages
$sqlSrc = Join-Path $root "safi_database.sql"
if (Test-Path $sqlSrc) {
    Copy-Item -Path $sqlSrc -Destination (Join-Path $outDir "safi_database.sql") -Force
}

# Zip the staging folder
Write-Host "Compressing into $zipPath..."
if (Test-Path $zipPath) {
    Remove-Item -Force $zipPath
}

Add-Type -AssemblyName System.IO.Compression.FileSystem
[System.IO.Compression.ZipFile]::CreateFromDirectory($staging, $zipPath, [System.IO.Compression.CompressionLevel]::Optimal, $false)

# Clean up staging
Remove-Item -Recurse -Force $staging

$zipSize = (Get-Item $zipPath).Length / 1MB
Write-Host "Deployment package created successfully! Size: $([math]::Round($zipSize, 2)) MB"
