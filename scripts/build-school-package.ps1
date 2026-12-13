# CS442 Task 1.4 - AI Declaration
# File: scripts/build-school-package.ps1
# AI Contribution: 60% AI-Assisted | 40% Independent Work
#
# AI-Assisted Sections:
#   - What: AI generated the PowerShell steps that build the FTP package and the live SQL
#     dump.
#   - Why: AI (Claude Code) was used to speed up the full-stack Laravel implementation from my
#     own designs, prototype and written prompts, so that I could spend my time on the
#     business rules, design and testing.
#   - Implications: the first AI drafts had real gaps here (tampered input, duplicate requests
#     and repeat payments, weak password rules, unguarded uploads, and settings that only
#     worked on localhost, not on the school server). I found these by auditing and stress-
#     testing the site, and they were fixed in the security-hardening and stress-test commits.
#
# Independent Contribution:
#   - What: I specified and drove the school-server deployment: the FTP-only constraint,
#     folder layout, v_ table prefix, permissions and the settings discovered while deploying.
#     I also reviewed, tested and debugged this file by hand before each commit.
#   - Why: these decisions affect real customers' money, accounts and data, so they had to
#     come from me (client alignment, security hardening and production reliability), not from
#     a generated default.

<#
.SYNOPSIS
    Builds an FTP-ready copy of Visions for the school server (no SSH needed).

.DESCRIPTION
    Reads deploy/school.env and writes deploy/out with:
      visions_app/            -> upload to your home folder (next to public_html)
      public_html/<folder>/   -> upload into public_html
      visions-live.sql        -> import in phpMyAdmin
      UPLOAD-STEPS.txt
    Needs PHP 8.4 (C:\php\8.4), Composer, Node and XAMPP MySQL running.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File scripts\build-school-package.ps1
#>
param(
    [string]$EnvFile = 'deploy\school.env',
    [string]$OutDir = 'deploy\out',
    [string]$MysqlBin = 'C:\xampp\mysql\bin',
    [int]$MysqlPort = 3307
)

$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
Set-Location $root
if (Test-Path 'C:\php\8.4\php.exe') { $env:Path = 'C:\php\8.4;' + $env:Path }

function Read-EnvFile([string]$path) {
    $values = @{}
    foreach ($line in Get-Content $path) {
        if ($line -match '^\s*([A-Z0-9_]+)\s*=\s*(.*)$') {
            $values[$Matches[1]] = $Matches[2].Trim().Trim('"')
        }
    }
    return $values
}

function Assert-Ok([string]$step) {
    if ($LASTEXITCODE -ne 0) { throw "$step failed (exit code $LASTEXITCODE)." }
}

function Write-Utf8([string]$path, [string]$text) {
    [IO.File]::WriteAllText($path, $text, (New-Object Text.UTF8Encoding $false))
}

# 1. Settings -----------------------------------------------------------------
if (-not (Test-Path $EnvFile)) {
    throw "Missing $EnvFile. Copy deploy\school.env.example to $EnvFile and fill it in."
}
$settings = Read-EnvFile $EnvFile
foreach ($key in 'APP_URL', 'DB_DATABASE', 'DEMO_PASSWORD', 'ADMIN_PASSWORD') {
    if (-not $settings[$key]) { throw "Set $key in $EnvFile." }
}
if (-not $settings['APP_KEY']) {
    $key = (& php artisan key:generate --show).Trim()
    Assert-Ok 'Generating APP_KEY'
    $text = (Get-Content $EnvFile -Raw) -replace '(?m)^APP_KEY=.*$', "APP_KEY=$key"
    Write-Utf8 (Resolve-Path $EnvFile) $text
    Write-Host "Generated APP_KEY and saved it in $EnvFile."
}

$urlPath = ([Uri]$settings['APP_URL']).AbsolutePath.TrimEnd('/')   # /~user/visions
$folder = ($urlPath -split '/')[-1]
if (-not $folder) { throw 'APP_URL must end with the site folder, e.g. .../~you/visions' }

$app = Join-Path $OutDir 'visions_app'
$web = Join-Path $OutDir "public_html\$folder"
if (Test-Path $OutDir) { Remove-Item $OutDir -Recurse -Force }
New-Item -ItemType Directory -Force $app, $web | Out-Null

# 2. Front-end assets -----------------------------------------------------------
Write-Host 'Building CSS and JS...'
& npm.cmd run build
Assert-Ok 'npm run build'

# 3. Application files ------------------------------------------------------------
Write-Host 'Copying the app...'
foreach ($dir in 'app', 'config', 'database\migrations', 'database\seeders', 'database\factories', 'resources', 'routes') {
    & robocopy $dir (Join-Path $app $dir) /E /NFL /NDL /NJH /NJS /NP | Out-Null
    if ($LASTEXITCODE -ge 8) { throw "Copying $dir failed." }
}
foreach ($file in 'artisan', 'composer.json', 'composer.lock', 'bootstrap\app.php', 'bootstrap\providers.php') {
    $target = Join-Path $app $file
    New-Item -ItemType Directory -Force (Split-Path $target) | Out-Null
    Copy-Item $file $target
}
# Empty, writable folders Laravel expects (no local logs, sessions or caches).
foreach ($dir in 'bootstrap\cache', 'storage\app\public', 'storage\app\private', 'storage\framework\cache\data',
                 'storage\framework\sessions', 'storage\framework\views', 'storage\logs') {
    New-Item -ItemType Directory -Force (Join-Path $app $dir) | Out-Null
    Write-Utf8 (Join-Path $app "$dir\.gitignore") "*`n!.gitignore`n"
}
# The server reads .env.server (see bootstrap/app.php): its .env path gets blanked after uploads.
Copy-Item $EnvFile (Join-Path $app '.env.server')
# Safety net if the folder ever ends up inside public_html.
Write-Utf8 (Join-Path $app '.htaccess') "Require all denied`nDeny from all`n"

Write-Host 'Installing PHP packages (no dev tools)...'
& composer install --no-dev --optimize-autoloader --no-interaction --working-dir=$app
Assert-Ok 'composer install'

# 4. Public web folder -------------------------------------------------------------
& robocopy public $web /E /XF hot /XD storage /NFL /NDL /NJH /NJS /NP | Out-Null
if ($LASTEXITCODE -ge 8) { throw 'Copying public failed.' }

$index = Join-Path $web 'index.php'
$indexPhp = (Get-Content $index -Raw).Replace("__DIR__.'/../", "__DIR__.'/../../visions_app/")
# The web folder is the public folder (build assets, favicon, uploads).
$indexPhp = $indexPhp.Replace("`$app->handleRequest(", "`$app->usePublicPath(__DIR__);`n`n`$app->handleRequest(")
if ($indexPhp -notmatch 'usePublicPath') { throw 'Could not patch index.php.' }
Write-Utf8 $index $indexPhp

$htaccess = Join-Path $web '.htaccess'
Write-Utf8 $htaccess ((Get-Content $htaccess -Raw).Replace("RewriteEngine On", "RewriteEngine On`n    RewriteBase $urlPath/"))

# 5. Live database dump --------------------------------------------------------------
Write-Host 'Building the live database...'
$mysql = Join-Path $MysqlBin 'mysql.exe'
$mysqldump = Join-Path $MysqlBin 'mysqldump.exe'
$buildDb = 'visions_build_' + (Get-Random -Maximum 999999)
& $mysql -u root -h 127.0.0.1 -P $MysqlPort -e "CREATE DATABASE $buildDb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
Assert-Ok 'Creating the build database (is XAMPP MySQL running?)'

$overrides = @{
    DB_CONNECTION = 'mariadb'; DB_HOST = '127.0.0.1'; DB_PORT = "$MysqlPort"; DB_DATABASE = $buildDb
    DB_USERNAME = 'root'; DB_PASSWORD = ''; DB_PREFIX = $settings['DB_PREFIX']; APP_TIMEZONE = $settings['APP_TIMEZONE']
    DEMO_PASSWORD = $settings['DEMO_PASSWORD']; ADMIN_PASSWORD = $settings['ADMIN_PASSWORD']
}
try {
    foreach ($k in $overrides.Keys) { Set-Item "env:$k" $overrides[$k] }
    & php artisan migrate:fresh --seed --force
    Assert-Ok 'Migrating and seeding'

    $dump = Join-Path $OutDir 'visions-live.body.sql'
    & $mysqldump -u root -h 127.0.0.1 -P $MysqlPort --single-transaction --skip-dump-date "--result-file=$dump" $buildDb
    Assert-Ok 'mysqldump'
} finally {
    foreach ($k in $overrides.Keys) { Remove-Item "env:$k" -ErrorAction SilentlyContinue }
    & $mysql -u root -h 127.0.0.1 -P $MysqlPort -e "DROP DATABASE IF EXISTS $buildDb"
}

$header = @"
-- Visions Braid Bar: live database for the school server, built $(Get-Date -Format 'yyyy-MM-dd HH:mm').
-- Select your database in phpMyAdmin, then Import this file. It only creates and replaces
-- Visions' own tables; other tables in the database are left alone.
-- Importing it again REPLACES all Visions data (bookings, payments, users).

"@
Write-Utf8 (Join-Path $OutDir 'visions-live.sql') ($header + [IO.File]::ReadAllText($dump))
Remove-Item $dump

# 6. Instructions -------------------------------------------------------------------
$steps = @"
Upload with FileZilla (or any FTP program):

1. visions_app           -> your home folder, NEXT TO public_html (not inside it)
2. public_html\$folder   -> inside public_html, so it becomes public_html/$folder
   (make sure .htaccess files are uploaded: in FileZilla, Server > Force showing hidden files)
3. Right-click visions_app/storage and visions_app/bootstrap/cache > File permissions >
   777, "Recurse into subdirectories", "Apply to all files and directories".
   (The web server runs as another user; without this every page is a plain HTTP 500.)
4. phpMyAdmin: select $($settings['DB_DATABASE']), Import > visions-live.sql
5. Open $($settings['APP_URL'])

Log in as admin@visions.test with ADMIN_PASSWORD from deploy\school.env.
"@
Write-Utf8 (Join-Path $OutDir 'UPLOAD-STEPS.txt') $steps

Write-Host ''
Write-Host "Done. Package in $OutDir"
Write-Host $steps
