@echo off
echo Verificando syntax PHP em todos arquivos do projeto...
echo ================================================
set erro_count=0

for /r %%f in (*.php) do (
    echo.
    echo [VERIFICANDO] %%f
    php -l "%%f"
    if !errorlevel! neq 0 (
        echo [ERRO] Syntax error em %%f
        set /a erro_count+=1
    ) else (
        echo [OK] %%f
    )
)

echo.
if %erro_count% equ 0 (
    echo ✅ Todos os %erro_count% arquivos PHP OK!
) else (
    echo ❌ Encontrados %erro_count% arquivos com erros.
)
pause
