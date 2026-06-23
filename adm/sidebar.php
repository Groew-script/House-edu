<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<aside class="menuesquerda">
    <div class="logo">
        <a href="index.php">
            <img src="../ini_elementos_icon.png" alt="House Edu" class="main-logo">
            <span>House Edu</span>
        </a>
    </div>
    <nav class="tblista">
        <ul>
            <li><a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>"><i data-lucide="layout-dashboard" class="nav-ico"></i> <span>Dashboard</span></a></li>
            <li><a href="usuarios.php" class="<?= $current_page == 'usuarios.php' || $current_page == 'ver_usuario.php' || $current_page == 'editar_usuario.php' ? 'active' : '' ?>"><i data-lucide="users" class="nav-ico"></i> <span>Usuários</span></a></li>
            <li><a href="canais.php" class="<?= $current_page == 'canais.php' ? 'active' : '' ?>"><i data-lucide="tv" class="nav-ico"></i> <span>Canais</span></a></li>
            <li><a href="comentarios.php" class="<?= $current_page == 'comentarios.php' ? 'active' : '' ?>"><i data-lucide="message-square" class="nav-ico"></i> <span>Comentários</span></a></li>
            <li><a href="verificacoes.php" class="<?= $current_page == 'verificacoes.php' ? 'active' : '' ?>"><i data-lucide="check-square" class="nav-ico"></i> <span>Verificações</span></a></li>
            <li><a href="estatisticas.php" class="<?= $current_page == 'estatisticas.php' ? 'active' : '' ?>"><i data-lucide="bar-chart-2" class="nav-ico"></i> <span>Estatísticas</span></a></li>
            <li><a href="configuracoes.php" class="<?= $current_page == 'configuracoes.php' ? 'active' : '' ?>"><i data-lucide="settings" class="nav-ico"></i> <span>Configurações</span></a></li>
            <li style="margin-top: auto; padding-top: 40px;">
                <a href="javascript:void(0)" onclick="confirmarSair('adm_logout.php')" style="color: rgba(255,255,255,0.5);">
                    <i data-lucide="log-out" class="nav-ico"></i> <span>Sair das Opções</span>
                </a>
            </li>
        </ul>
    </nav>
</aside>
