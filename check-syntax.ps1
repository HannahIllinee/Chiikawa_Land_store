Write-Host "Memeriksa Blade..." -ForegroundColor Cyan

php artisan view:cache

if ($LASTEXITCODE -ne 0) {
    Write-Host "GAGAL compile Blade." -ForegroundColor Red
    exit 1
}

$files = @(
    Get-ChildItem app,routes,config,bootstrap -Recurse -File -Filter *.php |
    Where-Object {
        $_.FullName -notmatch '[\\/]bootstrap[\\/]cache[\\/]'
    }
)

$files += @(
    Get-ChildItem storage/framework/views -File -Filter *.php
)

$errors = 0

foreach ($file in $files) {
    $result = & php -l $file.FullName 2>&1

    if ($LASTEXITCODE -ne 0) {
        $errors++

        $content = Get-Content -LiteralPath $file.FullName -Raw
        $source = [regex]::Match($content, '/\*\*PATH (.*?) ENDPATH\*\*/')

        Write-Host "`n[ERROR]" -ForegroundColor Red

        if ($source.Success) {
            Write-Host "Blade: $($source.Groups[1].Value)"
        } else {
            Write-Host "File: $($file.FullName)"
        }

        $result | ForEach-Object { Write-Host $_ }
    }
}

Write-Host "`nTotal diperiksa : $($files.Count)"
Write-Host "Total error     : $errors"

if ($errors -eq 0) {
    Write-Host "SEMUA SYNTAX OK!" -ForegroundColor Green
} else {
    Write-Host "ADA SYNTAX ERROR!" -ForegroundColor Red
}
