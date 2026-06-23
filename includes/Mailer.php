<?php

require_once __DIR__ . '/../config/mail.php';

function enviarEmail(string $para, string $nome, string $codigo): bool
{
    // Carrega autoload do Composer
    $autoload = __DIR__ . '/../vendor/autoload.php';
    $cfg = houseedu_mail_config();

    // Fallback para desenvolvimento local (mesmo que vendor não exista)
    if (($cfg['app_env'] ?? 'production') === 'local') {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['debug_code'] = $codigo;

        $logsDir = __DIR__ . '/../logs';
        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0777, true);
        }
        $logFile = $logsDir . '/mail_debug.log';
        $line = sprintf("[%s] DEBUG mail local: para=%s codigo=%s%s", date('Y-m-d H:i:s'), $para, $codigo, PHP_EOL);
        @file_put_contents($logFile, $line, FILE_APPEND);
        return true;
    }

    if (!is_readable($autoload)) {
        error_log('[HouseEdu][Mailer] vendor/autoload.php não encontrado.');
        return false;
    }

    require_once $autoload;

    if (!is_dir(__DIR__ . '/../logs')) {
        @mkdir(__DIR__ . '/../logs', 0777, true);
    }
    $logsDir = __DIR__ . '/../logs';
    $smtpDebugFile = $logsDir . '/mail_smtp_debug.log';

    if (!filter_var($para, FILTER_VALIDATE_EMAIL)) {
        error_log(sprintf('[HouseEdu][Mailer] endereço de destino inválido: %s', $para));
        return false;
    }

    if (!filter_var($cfg['from_address'], FILTER_VALIDATE_EMAIL)) {
        $cfg['from_address'] = $cfg['username'] ?? 'noreply@houseedu.com';
    }

    try {
        $mailClass = 'PHPMailer\\PHPMailer\\PHPMailer';
        $mail = new $mailClass(true);

        $mail->isSMTP();
        $mail->Host = $cfg['host'];
        $mail->Port = $cfg['port'];
        $mail->SMTPAuth = true;
        $mail->SMTPAutoTLS = false;
        $mail->SMTPDebug = $cfg['debug'];

        if ($cfg['debug'] > 0) {
            $mail->Debugoutput = function ($str, $level) use ($smtpDebugFile) {
                $line = sprintf("[%s] SMTP DEBUG: %s%s", date('Y-m-d H:i:s'), trim($str), PHP_EOL);
                @file_put_contents($smtpDebugFile, $line, FILE_APPEND);
            };
        }

        $mail->Username = $cfg['username'];
        $mail->Password = $cfg['password'];

        $enc = $cfg['encryption'];
        if ($enc === 'ssl') {
            $mail->SMTPSecure = $mailClass::ENCRYPTION_SMTPS;
        } elseif ($enc === 'tls') {
            $mail->SMTPSecure = $mailClass::ENCRYPTION_STARTTLS;
        } else {
            $mail->SMTPAutoTLS = true;
        }

        $mail->CharSet = 'UTF-8';
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true,
            ],
        ];

        $assunto = "Código de recuperação de senha - House Edu";

        $codigoEsc = htmlspecialchars($codigo, ENT_QUOTES, 'UTF-8');
        $nomeEsc = htmlspecialchars($nome ?: 'Utilizador', ENT_QUOTES, 'UTF-8');

        $mensagem = "
            <!DOCTYPE html>
            <html lang='pt-br'>
            <head>
                <meta charset='UTF-8'>
                <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            </head>
            <body style='margin: 0; padding: 0; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; background-color: #06060f; color: #ffffff; -webkit-font-smoothing: antialiased;'>
                <table width='100%' border='0' cellspacing='0' cellpadding='0' style='background-color: #06060f; padding: 40px 20px;'>
                    <tr>
                        <td align='center'>
                            <table width='100%' border='0' cellspacing='0' cellpadding='0' style='max-width: 600px; background-color: #12121c; border-radius: 16px; border: 1px solid #2a2a3b; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.5);'>
                                <tr>
                                    <td align='center' style='padding: 40px 20px 20px 20px;'>
                                        <h1 style='margin: 0; font-size: 28px; font-weight: 800; color: #ffffff; letter-spacing: -0.5px;'>
                                            House<span style='color: #7c5cfc;'>Edu</span>
                                        </h1>
                                        <p style='margin: 5px 0 0 0; font-size: 14px; color: #a78bfa;'>Educação que transforma. Sempre.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center' style='padding: 20px 40px;'>
                                        <h2 style='margin: 0 0 20px 0; font-size: 20px; font-weight: 600; color: #ffffff;'>Recuperação de Senha</h2>
                                        <p style='margin: 0 0 15px 0; font-size: 16px; color: #b4b4c7; line-height: 1.6; text-align: left;'>Olá, <strong style='color: #ffffff;'>{$nomeEsc}</strong>!</p>
                                        <p style='margin: 0 0 30px 0; font-size: 16px; color: #b4b4c7; line-height: 1.6; text-align: left;'>Recebemos um pedido para redefinir a senha da sua conta na House Edu. Utilize o código de verificação abaixo para continuar o processo:</p>
                                        
                                        <div style='background-color: rgba(124, 92, 252, 0.1); border: 2px dashed #7c5cfc; border-radius: 12px; padding: 25px; margin: 0 auto 30px auto; text-align: center;'>
                                            <span style='font-family: monospace; font-size: 42px; font-weight: 900; letter-spacing: 8px; color: #ffffff;'>{$codigoEsc}</span>
                                        </div>
                                        
                                        <table width='100%' border='0' cellspacing='0' cellpadding='0' style='margin-bottom: 30px;'>
                                            <tr>
                                                <td align='left' style='padding: 15px; background-color: rgba(255, 255, 255, 0.03); border-radius: 8px; border-left: 4px solid #eab308;'>
                                                    <p style='margin: 0; font-size: 14px; color: #b4b4c7; line-height: 1.5;'>
                                                        <strong style='color: #eab308;'>Atenção:</strong> Este código expira em <b>30 minutos</b> e só pode ser utilizado uma vez.
                                                    </p>
                                                </td>
                                            </tr>
                                        </table>
                                        
                                        <p style='margin: 0; font-size: 14px; color: #8a8a9e; line-height: 1.6; text-align: left;'>Se você não solicitou essa alteração, por favor ignore este e-mail. A sua conta continuará segura.</p>
                                    </td>
                                </tr>
                                <tr>
                                    <td align='center' style='padding: 30px 40px; background-color: rgba(0,0,0,0.2); border-top: 1px solid #2a2a3b;'>
                                        <p style='margin: 0 0 10px 0; font-size: 12px; color: #6e6e82;'>Este é um e-mail automático, por favor não responda.</p>
                                        <p style='margin: 0; font-size: 12px; color: #6e6e82;'>&copy; " . date('Y') . " House Edu. Todos os direitos reservados.</p>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </body>
            </html>
        ";

        $mail->setFrom($cfg['from_address'], $cfg['from_name']);
        $mail->addAddress($para);

        $mail->isHTML(true);
        $mail->Subject = $assunto;
        $mail->Body = $mensagem;
        $mail->AltBody = "Código de recuperação: {$codigo}. Expira em 30 minutos.";

        $mail->send();
        return true;
    } catch (Throwable $e) {
        $logsDir = __DIR__ . '/../logs';
        if (!is_dir($logsDir)) {
            @mkdir($logsDir, 0777, true);
        }
        $logFile = $logsDir . '/mail_error.log';
        $line = sprintf("[%s] Erro envio SMTP: para=%s codigo=%s msg=%s%s", date('Y-m-d H:i:s'), $para, $codigo, $e->getMessage(), PHP_EOL);
        @file_put_contents($logFile, $line, FILE_APPEND);
        return false;
    }
}

?>

