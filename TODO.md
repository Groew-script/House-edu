# TODO - Correções do Sistema House Edu

## Passo 1: Criar script de correção do banco (_fix_db.php)
- [x] Criar tabelas ausentes: user_progress, courses, modules, lessons
- [x] Corrigir hash da senha do admin@houseedu.com

## Passo 2: Corrigir Login/index.php
- [x] Remover session_destroy() do topo da página

## Passo 3: Corrigir adm/get_stats.php
- [x] Migrar consultas para novas tabelas (videos, users, comments, system_stats)
- [x] Corrigir nivel_id -> role_id

## Passo 4: Corrigir canal/controlador.php
- [x] Migrar canal -> channels, usuario -> users

## Passo 5: Corrigir gostar/controlador.php
- [x] Migrar gosto -> reactions, usar includes/db.php (PDO)

## Passo 6: Corrigir conexao.php
- [x] Corrigir UPDATE usuario -> UPDATE users
- [x] Remover referências a colunas inexistentes (Ativo, ultimo_acesso)

## Passo 7: Corrigir playlist.php
- [x] Migrar playlist -> playlists, canal -> channels, usuario -> users, postagem -> videos

## Passo 8: Corrigir session_guard.php
- [x] Ajustar mapeamento de rotas

## Passo 9: Corrigir meuCanal/controlador_canal.php
- [x] Remover tags PHP extras no final

## Passo 10: Executar script de banco e testar
- [x] Executar _fix_db.php
- [x] Testar login com admin@houseedu.com / admin123 (FUNCIONA!)
- [x] Verificar funcionalidades críticas (17 tabelas OK)
