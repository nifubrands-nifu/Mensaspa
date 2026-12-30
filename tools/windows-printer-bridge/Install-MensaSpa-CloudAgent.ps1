$ErrorActionPreference = 'Stop'
$cloud = Read-Host 'MensaSpa HTTPS site URL (e.g. https://spa.example.com)'
$uid = Read-Host 'Printer device UID from Back Office'
$token = Read-Host 'Printer bridge bearer token (secret)'
$queue = Read-Host 'Exact Windows printer queue name'
if (!$cloud.StartsWith('https://') -or !$uid -or !$token -or !$queue) { throw 'All values are required; HTTPS is mandatory.' }
python -m pip install --user pywin32
$dir = Join-Path $env:LOCALAPPDATA 'MensaSpa Printer Bridge'; New-Item -ItemType Directory -Force -Path $dir | Out-Null
Copy-Item (Join-Path $PSScriptRoot 'MensaSpa-CloudPrinterAgent.py') (Join-Path $dir 'agent.py') -Force
@("MENSA_SPA_CLOUD_URL=$cloud","MENSA_SPA_DEVICE_UID=$uid","MENSA_SPA_BRIDGE_TOKEN=$token","MENSA_SPA_PRINTER_NAME=$queue") | Set-Content (Join-Path $dir 'config.env') -Encoding ASCII
$runner = Join-Path $dir 'run-agent.ps1'
@('$config = Get-Content (Join-Path $PSScriptRoot 'config.env')', 'foreach ($line in $config) { $parts = $line -split '=', 2; if ($parts.Length -eq 2) { [Environment]::SetEnvironmentVariable($parts[0], $parts[1]) } }', 'python (Join-Path $PSScriptRoot 'agent.py')') | Set-Content $runner -Encoding UTF8
$acl = Get-Acl (Join-Path $dir 'config.env'); $acl.SetAccessRuleProtection($true, $false); $rule = New-Object System.Security.AccessControl.FileSystemAccessRule($env:USERNAME, 'FullControl', 'Allow'); $acl.SetAccessRule($rule); Set-Acl (Join-Path $dir 'config.env') $acl
$action = New-ScheduledTaskAction -Execute 'powershell.exe' -Argument ('-NoProfile -ExecutionPolicy Bypass -File "'+$runner+'"')
$trigger = New-ScheduledTaskTrigger -AtLogOn -User $env:USERNAME
Register-ScheduledTask -TaskName 'MensaSpa Cloud Printer Agent' -Action $action -Trigger $trigger -Description 'Authenticated HTTPS MensaSpa printer job bridge' -Force | Out-Null
Start-ScheduledTask -TaskName 'MensaSpa Cloud Printer Agent'
Write-Host 'Installed and started. Agent starts at this Windows user login and runs in background.' -ForegroundColor Green
Write-Host "Config/agent: $dir"
