<#
.SYNOPSIS
  Release a new ITPulse version: bumps style.css, commits, tags and pushes.
  GitHub Actions then builds itpulse.zip and publishes the release.

.EXAMPLE
  powershell -ExecutionPolicy Bypass -File bin\release.ps1 -Version 0.2.0
#>
param(
	[Parameter(Mandatory = $true)]
	[string]$Version
)

$ErrorActionPreference = 'Stop'

if ($Version -notmatch '^\d+\.\d+\.\d+$') {
	throw "Use a version like 1.2.3 (got '$Version')."
}

$root  = Split-Path $PSScriptRoot -Parent
$style = Join-Path $root 'style.css'

function Invoke-Git {
	& git -C $root @args
	if ($LASTEXITCODE -ne 0) { throw "git $($args -join ' ') failed." }
}

if (& git -C $root status --porcelain) {
	throw 'Commit or stash your changes first, so the release contains exactly what you expect.'
}

$text    = [IO.File]::ReadAllText($style)
$pattern = [regex]'(?m)^Version:[ \t]*(\S+)'
$current = $pattern.Match($text).Groups[1].Value
if ([version]$Version -le [version]$current) {
	throw "New version $Version must be higher than the current $current."
}

[IO.File]::WriteAllText($style, $pattern.Replace($text, "Version: $Version", 1), (New-Object Text.UTF8Encoding $false))

Invoke-Git add style.css
Invoke-Git commit -m "Release $Version"
Invoke-Git tag "v$Version"
Invoke-Git push
Invoke-Git push origin "v$Version"

Write-Host "Pushed v$Version. Watch the Release workflow on GitHub (Actions tab)."
