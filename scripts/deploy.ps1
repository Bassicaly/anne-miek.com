<#
.SYNOPSIS
  Deploys the committed site to Strato over SFTP with a folder swap.

.DESCRIPTION
  1. Builds a release from the committed files (git archive, so export-ignore
     in .gitattributes applies and untracked files never go live).
  2. Uploads it to a NEW folder next to the live one; the live site is untouched.
  3. Swaps by renaming: live -> website-prev-<stamp>, new -> live.
     If the second rename fails, the first is undone.
  4. Smoke test (real deploys only); on failure the swap is undone.

  -Test works inside the remote folder "deployTest" and never touches "website".
  Without -Test it works on the account root, where "website" is the live site.

  The password is asked for on every run. It is never stored in the repo and
  never written to disk. Host and user name come from scripts\deploy.local.psd1
  (gitignored); see scripts\deploy.local.example.psd1.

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

$RepoRoot = Resolve-Path (Join-Path $PSScriptRoot '..')
$PsftpPath = 'C:\Program Files\PuTTY\psftp.exe'
$ConfigPath = Join-Path $PSScriptRoot 'deploy.local.psd1'
$MaxReleaseMb = 10
$TarExe = Join-Path $env:SystemRoot 'System32\tar.exe'
$SmokeTestPaths = @('/', '/tarief.php', '/vergoedingen.php', '/css/main.css')


# --------------------------------------------------------------------- logging

# Output we do not use goes here (visible with -Verbose), never into a result.
function Write-Log {
	param(
		[Parameter(ValueFromPipeline)]$Message
	)

	process {
		Write-Verbose "$Message"
	}
}


# ---------------------------------------------------------------- configuration

function Get-DeployConfig {
	if (-not (Test-Path $PsftpPath)) {
		throw "psftp not found at $PsftpPath (install PuTTY)."
	}

	if (-not (Test-Path $ConfigPath)) {
		throw "Missing $ConfigPath. Copy deploy.local.example.psd1 and fill in host and user."
	}

	Import-PowerShellDataFile $ConfigPath
}

function Get-RemoteLayout {
	param(
		[bool]$Rehearsal,
		[string]$Stamp
	)

	if ($Rehearsal) {
		$base = '/deployTest'
	}
	else {
		$base = ''
	}

	[pscustomobject]@{
		Live     = "$base/website"
		Incoming = "$base/release-$Stamp"
		Previous = "$base/website-prev-$Stamp"
	}
}


# ------------------------------------------------------------------------- git

function Assert-DeployableRef {
	param(
		[string]$GitRef,
		[bool]$Rehearsal
	)

	if ($Rehearsal) {
		return
	}

	$branch = (git -C $RepoRoot rev-parse --abbrev-ref HEAD).Trim()
	if ($GitRef -eq 'HEAD' -and $branch -ne 'main') {
		throw "You are on '$branch'. Real deploys come from main (use -Ref to override)."
	}

	git -C $RepoRoot fetch -q 2>&1 | Write-Log
	$refCommit = (git -C $RepoRoot rev-parse $GitRef).Trim()
	$mainCommit = (git -C $RepoRoot rev-parse origin/main).Trim()
	if ($refCommit -ne $mainCommit) {
		throw "$GitRef is not the same commit as origin/main. Push or pull first."
	}
}

function Assert-NativeSuccess {
	param(
		[string]$FailureMessage
	)

	if ($LASTEXITCODE -ne 0) {
		throw $FailureMessage
	}
}

function New-Release {
	param(
		[string]$GitRef,
		[string]$WorkDir
	)

	$releaseDir = Join-Path $WorkDir 'site'
	$archivePath = Join-Path $WorkDir 'release.tar'
	New-Item -ItemType Directory $releaseDir | Write-Log

	git -C $RepoRoot archive --format=tar -o $archivePath $GitRef 2>&1 | Write-Log
	Assert-NativeSuccess 'git archive failed.'

	# Windows' own tar: the one Git Bash puts first on PATH cannot read C:\ paths.
	& $TarExe -xf $archivePath -C $releaseDir 2>&1 | Write-Log
	Assert-NativeSuccess 'Unpacking the release failed.'

	$files = @(Get-ChildItem $releaseDir -Recurse -File)
	if ($files.Count -eq 0) {
		throw 'The release is empty.'
	}

	$sizeMb = [math]::Round(($files | Measure-Object Length -Sum).Sum / 1MB, 1)
	if ($sizeMb -gt $MaxReleaseMb) {
		throw "Release is $sizeMb MB, far too big. Is export-ignore working?"
	}

	Write-Host "Release: $($files.Count) files, $sizeMb MB."
	$releaseDir
}


# ------------------------------------------------------------------------ sftp

function Read-Password {
	param(
		[string]$User
	)

	$secure = Read-Host "Strato password for $User" -AsSecureString
	[Net.NetworkCredential]::new('', $secure).Password
}

function Invoke-Sftp {
	param(
		$Session,
		[string[]]$Commands
	)

	$batchPath = Join-Path $Session.WorkDir 'batch.txt'
	Set-Content -Path $batchPath -Value $Commands -Encoding ascii

	try {
		$output = & $PsftpPath -batch -pw $Session.Password -b $batchPath "$($Session.User)@$($Session.Host)" 2>&1
		$exitCode = $LASTEXITCODE
	}
	finally {
		Remove-Item $batchPath -Force
	}

	$text = $output -join "`n"
	Write-Log "psftp $($Commands -join ' | ') -> exit $exitCode`n$text"

	[pscustomobject]@{
		Succeeded = ($exitCode -eq 0)
		Output    = $text
	}
}

function Assert-Sftp {
	param(
		$Result,
		[string]$FailureMessage
	)

	if (-not $Result.Succeeded) {
		throw "$FailureMessage`n$($Result.Output)"
	}
}


# ---------------------------------------------------------------- deploy steps

function Assert-CanLogIn {
	param(
		$Session
	)

	$result = Invoke-Sftp $Session @('pwd')
	Assert-Sftp $result "Could not log in. If this mentions the host key, connect once by hand with psftp to accept it."
}

function Initialize-RehearsalSite {
	param(
		$Session,
		$Layout
	)

	$exists = (Invoke-Sftp $Session @("ls $($Layout.Live)")).Succeeded
	if ($exists) {
		return
	}

	Write-Host 'Creating deployTest/website for the rehearsal...'
	Assert-Sftp (Invoke-Sftp $Session @("mkdir $($Layout.Live)")) 'Could not create the rehearsal site.'
}

function Publish-Release {
	param(
		$Session,
		$Layout,
		[string]$LocalDir
	)

	Write-Host "Uploading to $($Layout.Incoming) ..."
	$result = Invoke-Sftp $Session @(
		"mkdir $($Layout.Incoming)",
		"lcd `"$LocalDir`"",
		"cd $($Layout.Incoming)",
		'put -r .'
	)
	Assert-Sftp $result 'Upload failed (live site untouched).'
}

function Switch-ToIncoming {
	param(
		$Session,
		$Layout
	)

	Write-Host 'Swapping...'

	$result = Invoke-Sftp $Session @("rename $($Layout.Live) $($Layout.Previous)")
	Assert-Sftp $result "Could not rename the live folder (live site untouched; the upload stays as $($Layout.Incoming))."

	$result = Invoke-Sftp $Session @("rename $($Layout.Incoming) $($Layout.Live)")
	if (-not $result.Succeeded) {
		Undo-Switch $Session $Layout
		throw "Second rename failed; the previous site was put back.`n$($result.Output)"
	}
}

function Undo-Switch {
	param(
		$Session,
		$Layout
	)

	$result = Invoke-Sftp $Session @(
		"rename $($Layout.Live) $($Layout.Incoming)",
		"rename $($Layout.Previous) $($Layout.Live)"
	)

	if (-not $result.Succeeded) {
		Write-Warning "Rolling back FAILED. Check the folders by hand. Previous site: $($Layout.Previous)`n$($result.Output)"
	}
}

function Test-LiveSite {
	Write-Host 'Smoke test...'
	$allOk = $true

	foreach ($path in $SmokeTestPaths) {
		try {
			$status = (Invoke-WebRequest "$SiteUrl$path" -UseBasicParsing -TimeoutSec 20).StatusCode
		}
		catch {
			$status = 0
		}

		Write-Host "  $path -> $status"
		if ($status -ne 200) {
			$allOk = $false
		}
	}

	$allOk
}

function Show-RehearsalResult {
	param(
		$Session,
		$Layout
	)

	$listing = Invoke-Sftp $Session @("ls $($Layout.Live)")
	Write-Host "Rehearsal done. Contents of $($Layout.Live) now:`n$($listing.Output)"
	Write-Host "The previous folder is $($Layout.Previous). Remove it in FileZilla when finished."
}

function Confirm-LiveOrRollBack {
	param(
		$Session,
		$Layout,
		[string]$Commit
	)

	if (Test-LiveSite) {
		Write-Host "Deployed $Commit. Previous version kept as $($Layout.Previous) (delete it in FileZilla when you like)." -ForegroundColor Green
		return
	}

	Write-Host 'Smoke test failed. Swapping back...' -ForegroundColor Red
	Undo-Switch $Session $Layout
	throw 'Rolled back to the previous version.'
}


# ------------------------------------------------------------------------ main

function Invoke-Deploy {
	$config = Get-DeployConfig
	Assert-DeployableRef $Ref $Test.IsPresent

	$commit = (git -C $RepoRoot rev-parse --short $Ref).Trim()
	$stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
	$layout = Get-RemoteLayout $Test.IsPresent $stamp

	$workDir = Join-Path ([IO.Path]::GetTempPath()) "anne-miek-release-$stamp"
	New-Item -ItemType Directory $workDir | Write-Log

	try {
		Write-Host "Building release from $Ref ($commit)..."
		$releaseDir = New-Release $Ref $workDir

		$session = [pscustomobject]@{
			Host     = $config.Host
			User     = $config.User
			Password = Read-Password $config.User
			WorkDir  = $workDir
		}

		Assert-CanLogIn $session

		if ($Test) {
			Initialize-RehearsalSite $session $layout
		}

		Publish-Release $session $layout $releaseDir
		Switch-ToIncoming $session $layout

		if ($Test) {
			Show-RehearsalResult $session $layout
		}
		else {
			Confirm-LiveOrRollBack $session $layout $commit
		}
	}
	finally {
		Remove-Item $workDir -Recurse -Force -ErrorAction SilentlyContinue
	}
}

Invoke-Deploy
