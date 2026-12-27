#requires -Version 7.2
param([string]$SigningKeyPath)
$ErrorActionPreference='Stop'
$root=Split-Path -Parent $PSScriptRoot
$slug='smartbeaver-media'
$main=[IO.File]::ReadAllText((Join-Path $root "$slug.php"))
$version=[regex]::Match($main,'(?m)^ \* Version: (\d{1,5}\.\d{1,5}\.\d{1,5})\r?$').Groups[1].Value
$readme=[IO.File]::ReadAllText((Join-Path $root 'readme.txt'))
if(!$version -or !$main.Contains("const VERSION='$version';") -or !($readme -split '\r?\n' -contains "Stable tag: $version")){throw 'Inconsistent release version'}
$dist=Join-Path $root "dist/$version"
[void][IO.Directory]::CreateDirectory($dist)
$archivePath=Join-Path $dist "$slug-$version.zip"
$manifestPath=Join-Path $dist "$slug-manifest.json"
if(Test-Path -LiteralPath $manifestPath){throw 'Use a clean dist directory to avoid mixing release signatures.'}
$files=@('LICENSE','readme.txt',"$slug.php")
foreach($dir in @('assets','assets/guide','inc')){
    foreach($file in Get-ChildItem -LiteralPath (Join-Path $root $dir) -File){
        if($file.Name -cnotmatch '^[a-zA-Z0-9-]+\.(css|js|php|png|icc|webp)$' -or $file.LinkType){throw 'Unexpected file in plugin source'}
        $files+="$dir/$($file.Name)"
    }
}
$stream=[IO.File]::Open($archivePath,[IO.FileMode]::Create)
$zip=[IO.Compression.ZipArchive]::new($stream,[IO.Compression.ZipArchiveMode]::Create)
try{
    foreach($rel in $files|Sort-Object){
        $src=Join-Path $root $rel
        $entry=$zip.CreateEntry("$slug/$rel",[IO.Compression.CompressionLevel]::Optimal)
        $entry.LastWriteTime=[DateTimeOffset]::new(2000,1,1,0,0,0,[TimeSpan]::Zero)
        $entry.ExternalAttributes=-2119958528
        $writer=$entry.Open()
        try{
            $reader=[IO.File]::OpenRead($src)
            try{$reader.CopyTo($writer)}finally{$reader.Dispose()}
        }finally{$writer.Dispose()}
    }
}finally{$zip.Dispose()}
$digest=(Get-FileHash -LiteralPath $archivePath -Algorithm SHA256).Hash.ToLowerInvariant()
Copy-Item -LiteralPath $archivePath -Destination (Join-Path $dist "$slug.zip")
Write-Output "$slug $version SHA256 $digest"
if(!$SigningKeyPath){Write-Output 'Unsigned local build';return}
if(!$IsWindows){throw 'Signing requires Windows DPAPI.'}
Add-Type -AssemblyName System.Security.Cryptography.ProtectedData
$expected=[regex]::Match([IO.File]::ReadAllText((Join-Path $root 'inc/updates.php')),'(?s)-----BEGIN PUBLIC KEY-----(.+?)-----END PUBLIC KEY-----').Groups[1].Value -replace '\s',''
$rsa=[Security.Cryptography.RSA]::Create()
$bytes=$null
try{
    $bytes=[Security.Cryptography.ProtectedData]::Unprotect([IO.File]::ReadAllBytes((Resolve-Path -LiteralPath $SigningKeyPath).Path),$null,[Security.Cryptography.DataProtectionScope]::CurrentUser)
    $rsa.ImportPkcs8PrivateKey($bytes,[ref]$null)
    if([Convert]::ToBase64String($rsa.ExportSubjectPublicKeyInfo()) -cne $expected){throw 'Unexpected signing key'}
    $message=[Text.Encoding]::UTF8.GetBytes("$slug`n$version`n$digest")
    $signature=$rsa.SignData($message,[Security.Cryptography.HashAlgorithmName]::SHA256,[Security.Cryptography.RSASignaturePadding]::Pkcs1)
    $manifest=[ordered]@{slug=$slug;version=$version;sha256=$digest;signature=[Convert]::ToBase64String($signature)}
    [IO.File]::WriteAllText($manifestPath,($manifest|ConvertTo-Json -Compress))
}finally{
    if($bytes){[Array]::Clear($bytes,0,$bytes.Length)}
    $rsa.Dispose()
}
Write-Output 'Signed release ready in dist'
