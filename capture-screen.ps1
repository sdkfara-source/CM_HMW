param(
  [Parameter(Mandatory=$true)][string]$Name,
  [int]$DelaySeconds = 0,
  [switch]$ActivateBrowser
)

Add-Type @"
using System;
using System.Runtime.InteropServices;
public static class WinApi {
  [DllImport("user32.dll")] public static extern bool SetProcessDPIAware();
  [DllImport("user32.dll")] public static extern bool SetForegroundWindow(IntPtr hWnd);
  [DllImport("user32.dll")] public static extern bool ShowWindow(IntPtr hWnd, int nCmdShow);
  [DllImport("user32.dll")] public static extern bool SetWindowPos(IntPtr hWnd, IntPtr hWndInsertAfter, int x, int y, int cx, int cy, uint uFlags);
}
"@

# Capture real pixels instead of the scaled 1707x1067 desktop reported to
# DPI-unaware processes on this machine.
[WinApi]::SetProcessDPIAware() | Out-Null

Add-Type -AssemblyName System.Windows.Forms
Add-Type -AssemblyName System.Drawing

$win = $null
if ($ActivateBrowser) {
  $win = Get-Process msedge -ErrorAction SilentlyContinue |
    Where-Object { $_.MainWindowHandle -ne 0 } |
    Select-Object -First 1
  if (-not $win) {
    $win = Get-Process | Where-Object { $_.MainWindowHandle -ne 0 -and $_.ProcessName -match 'chrome|msedge|firefox' } | Select-Object -First 1
  }
  if ($win) {
    [WinApi]::ShowWindow($win.MainWindowHandle, 3) | Out-Null
    [WinApi]::SetWindowPos($win.MainWindowHandle, [IntPtr](-1), 0, 0, 0, 0, 0x0043) | Out-Null
    [WinApi]::SetForegroundWindow($win.MainWindowHandle) | Out-Null
    (New-Object -ComObject WScript.Shell).AppActivate($win.Id) | Out-Null
    Start-Sleep -Milliseconds 900
  }
}

if ($DelaySeconds -gt 0) {
  Start-Sleep -Seconds $DelaySeconds
}

# The taskbar can auto-hide; move the pointer to the bottom edge so the
# Windows clock/date are visible in the capture.
$bounds = [System.Windows.Forms.Screen]::PrimaryScreen.Bounds
[System.Windows.Forms.Cursor]::Position = New-Object System.Drawing.Point(
  [int]($bounds.Left + $bounds.Width / 2),
  [int]($bounds.Bottom - 2)
)
Start-Sleep -Milliseconds 1200

$bmp = New-Object System.Drawing.Bitmap($bounds.Width, $bounds.Height)
$gfx = [System.Drawing.Graphics]::FromImage($bmp)
$gfx.CopyFromScreen($bounds.Location, [System.Drawing.Point]::Empty, $bounds.Size)

if ($win) {
  [WinApi]::SetWindowPos($win.MainWindowHandle, [IntPtr](-2), 0, 0, 0, 0, 0x0043) | Out-Null
}

$dir = Join-Path $PSScriptRoot 'screenshots'
if (-not (Test-Path $dir)) { New-Item -ItemType Directory -Path $dir | Out-Null }
$path = Join-Path $dir ($Name + '.png')
$bmp.Save($path, [System.Drawing.Imaging.ImageFormat]::Png)
$gfx.Dispose()
$bmp.Dispose()
Write-Output $path
