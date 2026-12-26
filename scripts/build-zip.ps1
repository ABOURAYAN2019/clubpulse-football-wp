param(
    [string]$Version = '1.0.0'
)

$ErrorActionPreference = 'Stop'
$repoRoot = Split-Path -Parent $PSScriptRoot
$pluginDir = Join-Path $repoRoot 'clubpulse-football'
$distDir = Join-Path $repoRoot 'dist'

if (-not (Test-Path $distDir)) {
    New-Item -ItemType Directory -Path $distDir -Force | Out-Null
}

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$files = Get-ChildItem -Path $pluginDir -Recurse -File
$targets = @("clubpulse-football-$Version.zip", 'clubpulse-football.zip')

foreach ($name in $targets) {
    $zipPath = Join-Path $distDir $name
    if (Test-Path $zipPath) {
        Remove-Item $zipPath -Force
    }
    $zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)
    try {
        foreach ($file in $files) {
            $rel = $file.FullName.Substring($pluginDir.Length).TrimStart('\', '/').Replace('\', '/')
            $entry = "clubpulse-football/$rel"
            [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
                $zip,
                $file.FullName,
                $entry,
                [System.IO.Compression.CompressionLevel]::Optimal
            ) | Out-Null
        }
    } finally {
        $zip.Dispose()
    }
    $fi = Get-Item $zipPath
    Write-Host "Built: $($fi.FullName) ($($fi.Length) bytes)"
}

# Validate POSIX forward slashes only
$check = [System.IO.Compression.ZipFile]::OpenRead((Join-Path $distDir "clubpulse-football-$Version.zip"))
try {
    foreach ($e in $check.Entries) {
        if ($e.FullName -match '\\') {
            throw "Invalid backslash path in ZIP entry: $($e.FullName)"
        }
    }
    Write-Host "Verified $($check.Entries.Count) POSIX ZIP entries."
} finally {
    $check.Dispose()
}
