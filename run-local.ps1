# Rasmati local stack: MariaDB + PHP built-in server for OpenCart 4.1.0.4.
# ASCII only: PowerShell 5.1 needs a UTF-8 BOM for non-ASCII .ps1 files.
param([string]$Action = "start")

$root   = "D:\Download\SVU-F25\CM\HW\Last"
$web    = Join-Path $root "store"
$stack  = "D:\OpenCart"
$mysqld = Join-Path $stack "mariadb\bin\mysqld.exe"
$data   = Join-Path $stack "data"
$php    = Join-Path $stack "php\php.exe"
$ini    = Join-Path $stack "php\php.ini"
$logs   = Join-Path $root "logs"
$port   = 8080

New-Item -ItemType Directory -Force -Path $logs | Out-Null
function Log($m) { Write-Output ("[{0}] {1}" -f (Get-Date -Format "HH:mm:ss"), $m) }

function Stop-Stack {
  Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue |
    ForEach-Object { Stop-Process -Id $_.OwningProcess -Force -ErrorAction SilentlyContinue }
  Log "port $port released"
}

if ($Action -eq "stop") { Stop-Stack; exit 0 }
if ($Action -eq "restart") { Stop-Stack; Start-Sleep -Seconds 2 }

# ---- database ----
$dbListen = Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue
if (-not $dbListen) {
  Log "starting MariaDB"
  Start-Process -FilePath $mysqld -WindowStyle Hidden `
    -ArgumentList "--datadir=$data","--port=3306","--bind-address=127.0.0.1","--console" `
    -RedirectStandardOutput (Join-Path $logs "mysql.out.log") `
    -RedirectStandardError (Join-Path $logs "mysql.err.log")
  for ($i = 0; $i -lt 40; $i++) {
    Start-Sleep -Milliseconds 750
    if (Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue) { break }
  }
}
Log ("MariaDB listening: " + [bool](Get-NetTCPConnection -LocalPort 3306 -State Listen -ErrorAction SilentlyContinue))

# ---- web ----
$webListen = Get-NetTCPConnection -LocalPort $port -State Listen -ErrorAction SilentlyContinue
if (-not $webListen) {
  Log "starting PHP server on 127.0.0.1:$port -> $web"
  Start-Process -FilePath $php -WindowStyle Hidden -WorkingDirectory $web `
    -ArgumentList "-c","$ini","-S","127.0.0.1:$port","-t","$web" `
    -RedirectStandardOutput (Join-Path $logs "php.out.log") `
    -RedirectStandardError (Join-Path $logs "php.err.log")
  Start-Sleep -Seconds 2
} else {
  Log "port $port already in use (PID $($webListen.OwningProcess -join ','))"
}

foreach ($u in @("http://127.0.0.1:$port/index.php", "http://127.0.0.1:$port/install/index.php")) {
  try {
    $r = Invoke-WebRequest $u -UseBasicParsing -TimeoutSec 20
    Log ("{0} -> {1} ({2} bytes)" -f $u, $r.StatusCode, $r.RawContentLength)
  } catch {
    Log ("{0} -> {1}" -f $u, $_.Exception.Message)
  }
}
Log "done"
