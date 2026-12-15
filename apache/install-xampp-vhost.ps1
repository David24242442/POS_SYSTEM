param(
    [Parameter(Mandatory = $true)]
    [string]$RootDir,

    [Parameter(Mandatory = $true)]
    [string]$XamppDir
)

$ErrorActionPreference = 'Stop'

$PublicDir   = Join-Path $RootDir 'backend\public'
$DistDir     = Join-Path $RootDir 'frontend\dist\zyra-pos\browser'
if (-not (Test-Path (Join-Path $DistDir 'index.html'))) {
    $DistDir = Join-Path $RootDir 'frontend\dist\zyra-pos'
}

$HttpdConf   = Join-Path $XamppDir 'apache\conf\httpd.conf'
$VhostsConf  = Join-Path $XamppDir 'apache\conf\extra\httpd-vhosts.conf'
$HostsFile   = Join-Path $env:SystemRoot 'System32\drivers\etc\hosts'

# 1. Deploy compiled Angular SPA into backend\public (preserving index.php, .htaccess, .gitignore)
if (-not (Test-Path (Join-Path $DistDir 'index.html'))) {
    throw "Compiled Angular index.html not found in $DistDir. Run 'npm run build -- --configuration production' in frontend/ first."
}

$keepFiles = @('index.php', '.htaccess', '.gitignore')
Get-ChildItem -Path $PublicDir -Force | Where-Object { $keepFiles -notcontains $_.Name } | Remove-Item -Recurse -Force -ErrorAction SilentlyContinue
Copy-Item -Path (Join-Path $DistDir '*') -Destination $PublicDir -Recurse -Force

$copiedIndex = Join-Path $PublicDir 'index.html'
$spaTarget   = Join-Path $PublicDir 'spa.html'
if (Test-Path $copiedIndex) {
    Move-Item -Path $copiedIndex -Destination $spaTarget -Force
}
Write-Host "  [OK] Angular production bundle deployed to $PublicDir (spa.html)" -ForegroundColor Green

# 2. Backup httpd.conf and httpd-vhosts.conf (only on first run)
if (-not (Test-Path ($HttpdConf + '.adom.bak'))) {
    Copy-Item -Path $HttpdConf -Destination ($HttpdConf + '.adom.bak')
}
if (-not (Test-Path ($VhostsConf + '.adom.bak'))) {
    Copy-Item -Path $VhostsConf -Destination ($VhostsConf + '.adom.bak')
}

# 3. Update httpd.conf: enable mod_rewrite, enable httpd-vhosts.conf, add Listen 8088
$hc = Get-Content -Path $HttpdConf -Raw
$hc = [regex]::Replace($hc, '(?m)^#\s*(LoadModule\s+rewrite_module\s+modules/mod_rewrite\.so)', '$1')
$hc = [regex]::Replace($hc, '(?m)^#\s*(Include\s+conf/extra/httpd-vhosts\.conf)', '$1')
if ($hc -notmatch '(?m)^Listen\s+8088\b') {
    $hc = [regex]::Replace($hc, '(?m)^(Listen\s+80\b.*)$', "`$1`r`nListen 8088", 1)
}
Set-Content -Path $HttpdConf -Value $hc -Encoding ASCII
Write-Host "  [OK] Enabled mod_rewrite, httpd-vhosts.conf, and Listen 8088 in httpd.conf" -ForegroundColor Green

# 4. Update httpd-vhosts.conf idempotently using BEGIN/END markers
$pubSlash   = $PublicDir -replace '\\', '/'
$xamppSlash = $XamppDir  -replace '\\', '/'

$vc = Get-Content -Path $VhostsConf -Raw
$vc = [regex]::Replace($vc, '(?s)\r?\n?# BEGIN Signature ERP POS VHOST.*?# END Signature ERP POS VHOST\r?\n?', '')

$vhostBlock = @"

# BEGIN Signature ERP POS VHOST
# Default XAMPP localhost (keeps http://localhost/phpmyadmin working)
<VirtualHost *:80>
    ServerName localhost
    DocumentRoot "$xamppSlash/htdocs"
    <Directory "$xamppSlash/htdocs">
        Options Indexes FollowSymLinks Includes ExecCGI
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>

# Signature ERP + POS Primary VirtualHost -> http://adom.local
<VirtualHost *:80>
    ServerName adom.local
    ServerAlias www.adom.local signature.local www.signature.local
    DocumentRoot "$pubSlash"
    <Directory "$pubSlash">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex spa.html index.php
    </Directory>
    ErrorLog "logs/adom-erp-error.log"
    CustomLog "logs/adom-erp-access.log" combined
</VirtualHost>

# Signature ERP + POS Direct Port 8088 -> http://localhost:8088 (no hosts edit required)
<VirtualHost *:8088>
    ServerName localhost
    DocumentRoot "$pubSlash"
    <Directory "$pubSlash">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex spa.html index.php
    </Directory>
    ErrorLog "logs/adom-erp-8088-error.log"
    CustomLog "logs/adom-erp-8088-access.log" combined
</VirtualHost>
# END Signature ERP POS VHOST
"@

Set-Content -Path $VhostsConf -Value ($vc.TrimEnd() + "`r`n" + $vhostBlock + "`r`n") -Encoding ASCII
Write-Host "  [OK] Installed ADOM VirtualHosts into httpd-vhosts.conf" -ForegroundColor Green

# 5. Register adom.local in Windows hosts file (graceful if not elevated)
try {
    $hostsContent = Get-Content -Path $HostsFile -Raw
    if ($hostsContent -notmatch '(?m)^\s*127\.0\.0\.1\s+.*\badom\.local\b') {
        Add-Content -Path $HostsFile -Value "`r`n127.0.0.1    adom.local www.adom.local" -Encoding ASCII
        Write-Host "  [OK] Registered '127.0.0.1 adom.local' in Windows hosts file." -ForegroundColor Green
    } else {
        Write-Host "  [OK] 'adom.local' is already registered in Windows hosts file." -ForegroundColor Green
    }
} catch {
    Write-Host "  [INFO] Not running as Administrator - skipped Windows hosts file edit." -ForegroundColor Yellow
    Write-Host "         http://localhost:8088 works right now! To also enable http://adom.local," -ForegroundColor Yellow
    Write-Host "         right-click setup-xampp-vhost.bat and choose 'Run as administrator'." -ForegroundColor Yellow
}
