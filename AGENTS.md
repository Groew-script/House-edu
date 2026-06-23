# AI Agent Guidance for House Edu

## Purpose
This file helps AI coding agents quickly understand the PHP web application structure and the password recovery/email subsystem.

## Key files
- `includes/Mailer.php` — PHPMailer SMTP wrapper used to send recovery codes.
- `config/mail.php` — loads mail settings from `.env` or environment variables.
- `Senha_esqueceu/solicitar_recuperacao.php` — generates reset token, stores it in `users`, and sends the email.
- `Senha_esqueceu/validar_codigo.php` / `Senha_esqueceu/confirmar_codigo.php` — handles code validation after email delivery.
- `includes/db.php` — database connection used by recovery flow.

## Password recovery flow
1. User submits email on `Senha_esqueceu/index.php`.
2. `solicitar_recuperacao.php` validates the email and queries `users`.
3. If the user exists, it stores `reset_token` and `reset_expires_at` in the database.
4. It calls `enviarEmail()` in `includes/Mailer.php`.
5. `Mailer.php` uses SMTP settings from `config/mail.php`.
6. On `APP_ENV=local`, the mailer bypasses SMTP and logs `debug_code` to session/log.

## Mail configuration
- The SMTP config is loaded from `.env` in the project root.
- Supported variables:
  - `APP_ENV`
  - `MAIL_HOST`
  - `MAIL_PORT`
  - `MAIL_USERNAME`
  - `MAIL_PASSWORD`
  - `MAIL_ENCRYPTION`
  - `MAIL_FROM_ADDRESS`
  - `MAIL_FROM_NAME`
- If deployment uses a mail provider, failures for only some recipient emails usually point to SMTP server restrictions, relay policies, or `from` address rejection rather than application logic.

## Troubleshooting hints
- Check `logs/mail_error.log` for detailed PHPMailer exceptions.
- When `APP_ENV=local`, email is not sent; the code is written to log and return success.
- There is no hardcoded recipient in the recovery path, so recipient-specific failures are likely external to the app.

## Notes for agents
- Preserve existing PHP procedural conventions and minimal reliance on frameworks.
- Prefer editing the mailer or config integration only if the issue is clearly in SMTP setup or `from` header handling.
- Use `logs/mail_error.log` and `.env` check first before changing business logic.
