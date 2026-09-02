@echo off
REM ════════════════════════════════════════════════════════════
REM Script para iniciar MySQL e executar o sistema de recuperação
REM ════════════════════════════════════════════════════════════

echo.
echo ╔════════════════════════════════════════════════════════════╗
echo ║       Iniciando MySQL e Sistema de Recuperacao...         ║
echo ╚════════════════════════════════════════════════════════════╝
echo.

REM Verificar se MySQL está rodando
cd /d C:\xampp

echo [1/3] Verificando status do MySQL...
tasklist /FI "IMAGENAME eq mysqld.exe" 2>NUL | find /I /N "mysqld.exe">NUL
if "%ERRORLEVEL%"=="0" (
    echo ✓ MySQL já está rodando
) else (
    echo ✗ MySQL não está rodando, tentando iniciar...
    
    REM Tentar iniciar via xampp_control
    echo.
    echo ╔════════════════════════════════════════════════════════════╗
    echo ║  IMPORTANTE: Abra XAMPP Control Panel manualmente:        ║
    echo ║  C:\xampp\xampp-control.exe                               ║
    echo ║                                                            ║
    echo ║  Depois clique em "Start" ao lado de "MySQL"              ║
    echo ║  Aguarde aparecer "running" em VERDE                      ║
    echo ║                                                            ║
    echo ║  Depois feche e execute este script novamente              ║
    echo ╚════════════════════════════════════════════════════════════╝
    echo.
    timeout /t 5 /nobreak
    start "" "C:\xampp\xampp-control.exe"
    timeout /t 10 /nobreak
)

echo.
echo [2/3] Aguardando MySQL ficar pronto...
timeout /t 3 /nobreak

echo.
echo [3/3] Executando sistema de recuperação...
cd /d C:\xampp\htdocs\eco
php sistema_recuperacao_v2.php

echo.
pause
