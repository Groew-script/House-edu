# PowerShell script para lint PHP (evita erro &)
Write-Host "Verificando syntax PHP em todos arquivos..." -ForegroundColor Green
Write-Host ("=" * 50)

$erro_count = 0
$php_files = Get-ChildItem -Recurse -Filter "*.php"

foreach ($file in $php_files) {
    Write-Host "`n[VERIFICANDO] $($file.FullName)" -ForegroundColor Yellow
    $result = & php -l $file.FullName 2>&1
    
    if ($LASTEXITCODE -ne 0) {
        Write-Host "[ERRO] Syntax error em $($file.FullName)" -ForegroundColor Red
        $erro_count++
    } else {
        Write-Host "[OK] $($file.FullName)" -ForegroundColor Green
    }
}

Write-Host "`n" -NoNewline
if ($erro_count -eq 0) {
    Write-Host "✅ Todos os arquivos PHP OK!" -ForegroundColor Green
} else {
    Write-Host "❌ Encontrados $erro_count arquivos com erros." -ForegroundColor Red
}
