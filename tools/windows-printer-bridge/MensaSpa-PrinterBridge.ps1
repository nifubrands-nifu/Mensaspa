param([int]$Port = 17891)
$ErrorActionPreference = 'Stop'
$listener = [System.Net.HttpListener]::new()
$listener.Prefixes.Add("http://127.0.0.1:$Port/")
$allowedOrigin = $env:MENSA_SPA_ALLOWED_ORIGIN
if ([string]::IsNullOrWhiteSpace($allowedOrigin)) {
    Write-Host 'Set MENSA_SPA_ALLOWED_ORIGIN to the exact origin of your MensaSpa site.' -ForegroundColor Yellow
    Write-Host 'Example: $env:MENSA_SPA_ALLOWED_ORIGIN = "http://mensaspa.test"' -ForegroundColor Yellow
    exit 1
}
$listener.Start()
Write-Host "MensaSpa Windows Printer Bridge listening on http://127.0.0.1:$Port/" -ForegroundColor Green
Write-Host "Allowed browser origin: $allowedOrigin"
function Send-Json($response, [int]$status, $data) {
    $json = $data | ConvertTo-Json -Depth 6 -Compress
    $bytes = [System.Text.Encoding]::UTF8.GetBytes($json)
    $response.StatusCode = $status
    $response.ContentType = 'application/json; charset=utf-8'
    $response.ContentLength64 = $bytes.Length
    $response.OutputStream.Write($bytes, 0, $bytes.Length)
    $response.OutputStream.Close()
}
try {
    while ($listener.IsListening) {
        $context = $listener.GetContext()
        $request = $context.Request
        $response = $context.Response
        $origin = $request.Headers['Origin']
        if ($origin -ne $allowedOrigin) {
            Send-Json $response 403 @{ ok = $false; error = "Origin '$origin' is not allowed. Restart the bridge and enter exactly: $allowedOrigin" }
            continue
        }
        $response.Headers.Add('Access-Control-Allow-Origin', $allowedOrigin)
        $response.Headers.Add('Vary', 'Origin')
        $response.Headers.Add('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
        $response.Headers.Add('Access-Control-Allow-Headers', 'Content-Type')
        # Chrome/Edge Private Network Access preflight for a hosted site calling loopback.
        if ($request.Headers['Access-Control-Request-Private-Network'] -eq 'true') {
            $response.Headers.Add('Access-Control-Allow-Private-Network', 'true')
        }
        if ($request.HttpMethod -eq 'OPTIONS') {
            $response.StatusCode = 204
            $response.Close()
            continue
        }
        try {
            if ($request.HttpMethod -eq 'GET' -and $request.Url.AbsolutePath -eq '/printers') {
                Import-Module PrintManagement -ErrorAction Stop
                $printers = @(Get-Printer | Sort-Object Name | ForEach-Object { @{ name = $_.Name; driver = $_.DriverName; port = $_.PortName; shared = [bool]$_.Shared } })
                Send-Json $response 200 @{ ok = $true; printers = $printers }
                continue
            }
            if ($request.HttpMethod -eq 'POST' -and $request.Url.AbsolutePath -eq '/serial-test') {
                $reader = [System.IO.StreamReader]::new($request.InputStream, $request.ContentEncoding)
                $payload = ($reader.ReadToEnd() | ConvertFrom-Json); $reader.Close()
                $portName = [string]$payload.serial_port; $baud = [int]($payload.baud_rate -as [int]); if ($baud -le 0) { $baud = 9600 }
                if ($portName -notmatch '^COM[0-9]+$') { throw 'Serial port must be a Windows COM port such as COM3.' }
                $serial = [System.IO.Ports.SerialPort]::new($portName, $baud, [System.IO.Ports.Parity]::None, 8, [System.IO.Ports.StopBits]::One)
                try { $serial.Open(); $serial.Write([byte[]](0x1B,0x40)); $serial.WriteLine('MensaSpa serial printer test'); $serial.WriteLine((Get-Date -Format 'yyyy-MM-dd HH:mm:ss')); $serial.WriteLine('COM port write completed'); $serial.Write([byte[]](0x0A,0x0A)); $serial.Close() }
                finally { if ($serial.IsOpen) { $serial.Close() }; $serial.Dispose() }
                Send-Json $response 200 @{ ok = $true; serial_port = $portName; status = 'dispatched'; message = 'ESC/POS test bytes written to serial port. Physical output is not confirmed.' }
                continue
            }
            if ($request.HttpMethod -eq 'POST' -and $request.Url.AbsolutePath -eq '/test') {
                $reader = [System.IO.StreamReader]::new($request.InputStream, $request.ContentEncoding)
                $body = $reader.ReadToEnd(); $reader.Close()
                $payload = $body | ConvertFrom-Json
                $name = [string]$payload.printer_name
                if ([string]::IsNullOrWhiteSpace($name)) { throw 'Printer name is required.' }
                $printer = Get-Printer -Name $name -ErrorAction Stop
                $testText = "MensaSpa printer test`r`nPrinter: $name`r`nSubmitted: $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')`r`n`r`n"
                $testText | Out-Printer -Name $printer.Name
                Send-Json $response 200 @{ ok = $true; printer_name = $printer.Name; status = 'submitted'; message = 'Test document submitted to the Windows spooler. Physical output is not confirmed.' }
                continue
            }
            Send-Json $response 404 @{ ok = $false; error = 'Endpoint not found.' }
        } catch {
            Send-Json $response 500 @{ ok = $false; error = $_.Exception.Message }
        }
    }
} finally {
    $listener.Stop(); $listener.Close()
}
