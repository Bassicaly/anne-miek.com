<#
.SYNOPSIS
  Deploys the committed site to Strato over SFTP with a folder swap.

.DESCRIPTION
  1. Builds a release from the committed files (git archive, so export-ignore
     in .gitattributes applies and untracked files never go live).
  2. Uploads it to a NEW folder next to the live one (the live site is untouched).
  3. Renames: live -> <live>-prev-<stamp>, new -> live. If the second rename
     fails, the first is undone.
  4. Smoke test (live mode only); on failure the swap is undone.

  -Test works inside the remote folder "deployTest" (never touches "website").
  Without -Test it works on the account root, where "website" is the live site.

  The password is asked for when the script runs. It is never stored in the
  repo and never written to disk. Host and user name come from
  scripts\deploy.local.psd1 (gitignored), see scripts\deploy.local.example.psd1.

.EXAMPLE
  .\scripts\deploy.ps1 -Test     # rehearsal in deployTest
  .\scripts\deploy.ps1           # the real thing
#>
[CmdletBinding()]
param(
	[switch]$Test,
	[string]$Ref = 'HEAD',
	[string]$SiteUrl = 'https://www.anne-miek.com'
)

$ErrorActionPreference = 'Stop'
$repo = Resolve-Path (Join-Path $PSScriptRoot '..')
$psftp = 'C:\Program Files\PuTTY\psftp.exe'
if (-not (Test-Path $psftp)) { throw "psftp not found at $psftp (install PuTTY)." }

$cfgPath = Join-Path $PSScriptRoot 'deploy.local.psd1'
if (-not (Test-Path $cfgPath)) { throw "Missing $cfgPath. Copy deploy.local.example.psd1 and fill in host and user." }
$cfg = Import-PowerShellDataFile $cfgPath

# Refuse to deploy something that is not on main, or that is not pushed.
Push-Location $repo
try {
	$branch = (git rev-parse --abbrev-ref HEAD).Trim()
	if ($Ref -eq 'HEAD' -and $branch -ne 'main' -and -not $Test) {
		throw "You are on '$branch'. Real deploys come from main (use -Ref to override)."
	}
	if (-not $Test) {
		git fetch -q
		if ((git rev-parse $Ref).Trim() -ne (git rev-parse origin/main).Trim()) {
			throw "$Ref is not the same commit as origin/main. Push or pull first."
		}
	}
	$commit = (git rev-parse --short $Ref).Trim()
} finally { Pop-Location }

$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
$base = if ($Test) { '/deployTest' } else { '' }
$live = "$base/website"
$new = "$base/release-$stamp"
$prev = "$base/website-prev-$stamp"

$work = Join-Path ([IO.Path]::GetTempPath()) "anne-miek-release-$stamp"
New-Item -ItemType Directory $work | Out-Null
$localRelease = Join-Path $work 'site'
New-Item -ItemType Directory $localRelease | Out-Null

Write-Host "Building release from $Ref ($commit)..."
$tar = Join-Path $work 'release.tar'
git -C $repo archive --format=tar -o $tar $Ref
tar -xf $tar -C $localRelease
$count = (Get-ChildItem $localRelease -Recurse -File).Count
$mb = [math]::Round(((Get-ChildItem $localRelease -Recurse -File | Measure-Object Length -Sum).Sum / 1MB), 1)
Write-Host "Release: $count files, $mb MB."
if ($mb -gt 10) { throw "Release is $mb MB, which is far too big. Is export-ignore working?" }

$sec = Read-Host "Strato password for $($cfg.User)" -AsSecureString
$pw = [Runtime.InteropServices.Marshal]::PtrToStringBSTR([Runtime.InteropServices.Marshal]::SecureStringToBSTR($sec))

function Invoke-Sftp([string[]]$Commands) {
	$batch = Join-Path $work 'batch.txt'
	Set-Content -Path $batch -Value $Commands -Encoding ascii
	$out = & $psftp -batch -pw $pw -b $batch "$($cfg.User)@$($cfg.Host)" 2>&1
	$code = $LASTEXITCODE
	Remove-Item $batch -Force
	[pscustomobject]@{ Code = $code; Output = ($out -join "`n") }
}

try {
	$r = Invoke-Sftp @('pwd')
	if ($r.Code -ne 0) { throw "Could not log in:`n$($r.Output)`nIf it mentions the host key, connect once by hand with psftp to accept it." }

	if ($Test) {
		# Rehearsal needs a "website" to swap; create it on first use.
		$r = Invoke-Sftp @("ls $live")
		if ($r.Code -ne 0) { Write-Host 'Creating deployTest/website for the rehearsal...'; [void](Invoke-Sftp @("mkdir $live")) }
	}

	Write-Host "Uploading to $new ..."
	$r = Invoke-Sftp (@("mkdir $new", "lcd `"$localRelease`"", "cd $new", 'put -r .'))
	if ($r.Code -ne 0) { throw "Upload failed (live site untouched):`n$($r.Output)" }

	Write-Host 'Swapping...'
	$r = Invoke-Sftp @("rename $live $prev")
	if ($r.Code -ne 0) { throw "Could not rename the live folder (live site untouched; the upload stays as $new):`n$($r.Output)" }
	$r = Invoke-Sftp @("rename $new $live")
	if ($r.Code -ne 0) {
		[void](Invoke-Sftp @("rename $prev $live"))
		throw "Second rename failed; the previous site was put back:`n$($r.Output)"
	}

	if ($Test) {
		$r = Invoke-Sftp @("ls $live")
		Write-Host "Rehearsal done. Contents of $live now:`n$($r.Output)"
		Write-Host "The old one is $prev. Remove deployTest content in FileZilla when finished."
	} else {
		Write-Host 'Smoke test...'
		$ok = $true
		foreach ($p in '/', '/tarief.php', '/vergoedingen.php', '/css/main.css') {
			try { $code = (Invoke-WebRequest "$SiteUrl$p" -UseBasicParsing -TimeoutSec 20).StatusCode } catch { $code = 0 }
			Write-Host "  $p -> $code"
			if ($code -ne 200) { $ok = $false }
		}
		if (-not $ok) {
			Write-Host 'Smoke test failed. Swapping back...' -ForegroundColor Red
			[void](Invoke-Sftp @("rename $live $new", "rename $prev $live"))
			throw 'Rolled back to the previous version.'
		}
		Write-Host "Deployed $commit. Previous version kept as $prev (delete it in FileZilla when you like)." -ForegroundColor Green
	}
} finally {
	$pw = $null
	Remove-Item $work -Recurse -Force -ErrorAction SilentlyContinue
}
