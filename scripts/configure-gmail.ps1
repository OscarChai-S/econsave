param(
    [string]$Email,
    [SecureString]$AppPassword,
    [string]$ConfigurationPath
)

$ErrorActionPreference = 'Stop'
$repositoryRoot = Split-Path -Parent $PSScriptRoot
if (-not $ConfigurationPath) {
    $ConfigurationPath = Join-Path $repositoryRoot 'storage/gmail-config.json'
}
if (-not $Email) {
    $Email = Read-Host 'Gmail address to send Econsave emails from'
}
$Email = $Email.Trim()
try {
    $parsedAddress = [System.Net.Mail.MailAddress]::new($Email)
    if ($parsedAddress.Address -ne $Email -or $Email -match '[\r\n]') {
        throw 'Invalid address'
    }
} catch {
    throw 'Enter a valid Gmail sending address.'
}
if (-not $AppPassword) {
    $AppPassword = Read-Host 'Google App Password (16 characters, hidden input)' -AsSecureString
}
$secretPointer = [IntPtr]::Zero
try {
    $secretPointer = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($AppPassword)
    $secretText = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($secretPointer) -replace '\s+', ''
    if ($secretText -notmatch '^[a-zA-Z0-9]{16}$') {
        throw 'Enter the 16-character Google App Password, not your normal Google password.'
    }
    $configuration = @{ mail_mode = 'gmail'; username = $Email; app_password = $secretText } | ConvertTo-Json
    $directory = Split-Path -Parent ([System.IO.Path]::GetFullPath($ConfigurationPath))
    if (-not (Test-Path -LiteralPath $directory)) {
        New-Item -ItemType Directory -Path $directory | Out-Null
    }
    [System.IO.File]::WriteAllText($ConfigurationPath, $configuration, [System.Text.UTF8Encoding]::new($false))
    Write-Output 'Gmail settings saved privately. No email has been sent.'
    Write-Output 'Settings format was checked; Google authentication and inbox delivery have not been tested.'
    Write-Output 'Reload signup and request a verification email, then confirm receipt in the destination inbox.'
} finally {
    if ($secretPointer -ne [IntPtr]::Zero) {
        [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($secretPointer)
    }
    $secretText = $null
    $configuration = $null
}
