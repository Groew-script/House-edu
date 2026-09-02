@echo off
chcp 65001 > nul
echo ============================================================
echo   LIBERANDO ACESSO AO XAMPP NA REDE WI-FI (PORTA 80)
echo ============================================================
echo.
echo Adicionando regra no Firewall do Windows...
netsh advfirewall firewall delete rule name="XAMPP Apache HTTP (Port 80)" > nul 2>&1
netsh advfirewall firewall add rule name="XAMPP Apache HTTP (Port 80)" dir=in action=allow protocol=TCP localport=80
echo.
if %errorlevel% equ 0 (
    echo [SUCESSO] Porta 80 liberada no Firewall!
    echo Dispositivos no Wi-Fi ja podem acessar o sistema pelo IP local.
) else (
    echo [ERRO] Clique com o botao direito neste arquivo e escolha 'Executar como Administrador'.
)
echo.
pause
