(function() {
    // Bloqueia a funcionalidade de voltar do navegador
    history.pushState(null, null, location.href);
    window.onpopstate = function() {
        history.go(1);
    };

    // Impede o menu de contexto (clique direito) para evitar "Voltar" pelo menu
    document.addEventListener('contextmenu', event => event.preventDefault());

    console.log("Sistema de Navegação Controlada Ativado.");
})();
