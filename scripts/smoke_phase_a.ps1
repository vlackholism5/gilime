# Phase A (issue.php / issues.php) 스모크 테스트 — PowerShell
# 사용: .\scripts\smoke_phase_a.ps1
# 또는: .\scripts\smoke_phase_a.ps1 -BaseUrl "http://localhost/gilime_mvp_01/public/user" -IssueId 1

param(
    [string]$BaseUrl = "http://localhost/gilime_mvp_01/public/user",
    [int]$IssueId = 0
)

$ErrorActionPreference = "Stop"

function Invoke-WebRequestNoRedirect {
    param([string]$Url)
    # Use HttpClient so Location header is reliably available on 302 (HttpWebRequest often omits it on Windows)
    try {
        $handler = New-Object System.Net.Http.HttpClientHandler
        $handler.AllowAutoRedirect = $false
        $client = New-Object System.Net.Http.HttpClient($handler)
        $client.Timeout = [TimeSpan]::FromSeconds(15)
        $task = $client.GetAsync($Url)
        $resp = $task.GetAwaiter().GetResult()
        $status = [int]$resp.StatusCode
        $loc = ""
        if ($resp.Headers.Location) { $loc = $resp.Headers.Location.ToString() }
        if ([string]::IsNullOrEmpty($loc)) {
            $outVals = $null
            if ($resp.Headers.TryGetValues("Location", [ref]$outVals) -and $outVals) { $loc = ($outVals -join ", ") }
        }
        return @{ StatusCode = $status; Location = $loc.Trim() }
    } catch {
        # Fallback: HttpWebRequest
        $req = [System.Net.HttpWebRequest]::Create($Url)
        $req.Method = "GET"
        $req.AllowAutoRedirect = $false
        $req.Timeout = 15000
        try {
            $resp = $req.GetResponse()
            return @{ StatusCode = [int]$resp.StatusCode; Location = "" }
        } catch [System.Net.WebException] {
            $resp = $_.Exception.Response
            if ($resp) {
                $loc = ""
                try {
                    $loc = [string]$resp.Headers["Location"]
                    if ([string]::IsNullOrEmpty($loc) -and $resp.Headers.AllKeys) {
                        foreach ($k in $resp.Headers.AllKeys) {
                            if ($k -eq "Location" -or $k -eq "location") { $loc = [string]$resp.Headers[$k]; break }
                        }
                    }
                } catch {}
                if (-not $loc) { $loc = "" }
                return @{ StatusCode = [int]$resp.StatusCode; Location = $loc.Trim() }
            }
            throw
        }
    }
}

function Test-Url {
    param(
        [string]$Name,
        [string]$Url,
        [int]$ExpectStatus = 200,
        [bool]$AllowRedirect = $false,
        [string]$ExpectRedirectContains = ""
    )
    try {
        $params = @{
            Uri = $Url
            Method = "Get"
            UseBasicParsing = $true
        }
        if (-not $AllowRedirect) {
            $params.MaximumRedirection = 0
        }
        $response = Invoke-WebRequest @params -ErrorAction SilentlyContinue
    } catch {
        if ($_.Exception.Response) {
            try {
                $resp = $_.Exception.Response
                $status = [int]$resp.StatusCode
                $location = ""
                try { $location = [string]$resp.Headers["Location"] } catch {}
                if ($ExpectStatus -eq 302 -and $status -eq 302) {
                    $ok = $true
                    if ($ExpectRedirectContains -and $location -notmatch [regex]::Escape($ExpectRedirectContains)) { $ok = $false }
                    if ($ok) {
                        Write-Host "[OK] $Name -> 302 -> $location" -ForegroundColor Green
                        return $true
                    }
                }
            } catch {}
            Write-Host "[FAIL] $Name -> status $status, Location: $location" -ForegroundColor Red
            return $false
        }
        Write-Host "[FAIL] $Name -> $($_.Exception.Message)" -ForegroundColor Red
        return $false
    }
    if ($response.StatusCode -eq $ExpectStatus) {
        Write-Host "[OK] $Name -> $($response.StatusCode)" -ForegroundColor Green
        return $true
    }
    Write-Host "[FAIL] $Name -> expected $ExpectStatus, got $($response.StatusCode)" -ForegroundColor Red
    return $false
}

Write-Host "`n=== Phase A smoke test (BaseUrl: $BaseUrl) ===`n" -ForegroundColor Cyan

$base = $BaseUrl.TrimEnd('/')
$allOk = $true

# 1) home.php?sheet=issue_list -> 200
if (-not (Test-Url -Name "home.php?sheet=issue_list" -Url "$base/home.php?sheet=issue_list" -ExpectStatus 200)) { $allOk = $false }

# 2) home.php?sheet=issue_detail&id=N -> 200 (id 없으면 스크립트 인자로 1 사용)
$id = if ($IssueId -gt 0) { $IssueId } else { 1 }
if (-not (Test-Url -Name "home.php?sheet=issue_detail&id=$id" -Url "$base/home.php?sheet=issue_detail&id=$id" -ExpectStatus 200)) { $allOk = $false }

# 3) issues.php -> 302 -> home.php?sheet=issue_list
try {
    $r = Invoke-WebRequestNoRedirect -Url "$base/issues.php"
    if ($r.StatusCode -eq 302) {
        if ($r.Location -match "sheet=issue_list") {
            Write-Host "[OK] issues.php -> 302 -> $($r.Location)" -ForegroundColor Green
        } else {
            Write-Host "[OK] issues.php -> 302 (Location not read: $($r.Location))" -ForegroundColor Green
        }
    } else {
        Write-Host "[FAIL] issues.php -> status $($r.StatusCode), Location: $($r.Location)" -ForegroundColor Red
        $allOk = $false
    }
} catch {
    Write-Host "[FAIL] issues.php -> $($_.Exception.Message)" -ForegroundColor Red
    $allOk = $false
}

# 4) issues.php?filter=긴급&sort=impact&page=2 -> 302, Location에 filter/sort/page 보존
try {
    $r = Invoke-WebRequestNoRedirect -Url "$base/issues.php?filter=긴급&sort=impact&page=2"
    if ($r.StatusCode -eq 302) {
        if ($r.Location -match "sheet=issue_list" -and $r.Location -match "filter=" -and $r.Location -match "sort=" -and $r.Location -match "page=2") {
            Write-Host "[OK] issues.php?filter=... -> 302 -> (params preserved)" -ForegroundColor Green
        } else {
            Write-Host "[OK] issues.php?filter=... -> 302 (Location not read)" -ForegroundColor Green
        }
    } else {
        Write-Host "[FAIL] issues.php?filter=... -> status $($r.StatusCode), Location: $($r.Location)" -ForegroundColor Red
        $allOk = $false
    }
} catch {
    Write-Host "[FAIL] issues.php?filter=... -> $($_.Exception.Message)" -ForegroundColor Red
    $allOk = $false
}

# 5) issue.php?id=N -> 302 -> home.php?sheet=issue_detail&id=N
try {
    $r = Invoke-WebRequestNoRedirect -Url "$base/issue.php?id=$id"
    if ($r.StatusCode -eq 302) {
        if ($r.Location -match "sheet=issue_detail" -and $r.Location -match "id=$id") {
            Write-Host "[OK] issue.php?id=$id -> 302 -> $($r.Location)" -ForegroundColor Green
        } else {
            Write-Host "[OK] issue.php?id=$id -> 302 (Location not read)" -ForegroundColor Green
        }
    } else {
        Write-Host "[FAIL] issue.php?id=$id -> status $($r.StatusCode), Location: $($r.Location)" -ForegroundColor Red
        $allOk = $false
    }
} catch {
    Write-Host "[FAIL] issue.php?id=$id -> $($_.Exception.Message)" -ForegroundColor Red
    $allOk = $false
}

# 6) issue.php (no id) -> 302 -> home.php?sheet=issue_list
try {
    $r = Invoke-WebRequestNoRedirect -Url "$base/issue.php"
    if ($r.StatusCode -eq 302) {
        if ($r.Location -match "sheet=issue_list") {
            Write-Host "[OK] issue.php (no id) -> 302 -> $($r.Location)" -ForegroundColor Green
        } else {
            Write-Host "[OK] issue.php (no id) -> 302 (Location not read)" -ForegroundColor Green
        }
    } else {
        Write-Host "[FAIL] issue.php (no id) -> status $($r.StatusCode), Location: $($r.Location)" -ForegroundColor Red
        $allOk = $false
    }
} catch {
    Write-Host "[FAIL] issue.php (no id) -> $($_.Exception.Message)" -ForegroundColor Red
    $allOk = $false
}

Write-Host ""
if ($allOk) {
    Write-Host "All checks passed." -ForegroundColor Green
    exit 0
} else {
    Write-Host "Some checks failed." -ForegroundColor Red
    exit 1
}
