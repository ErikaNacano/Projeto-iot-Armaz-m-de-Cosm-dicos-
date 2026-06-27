<?php
// =============================================
// TERMINAR SESSÃO (LOGOUT)
// =============================================

// =============================================
// INICIAR A SESSÃO
// =============================================

// session_start() inicia a sessão (ou continua a sessão existente)
// A sessão é um mecanismo para manter dados entre páginas
// Os dados da sessão ficam armazenados no servidor
session_start();

// =============================================
// DESTRUIR A SESSÃO
// =============================================

// session_destroy() destrói TODOS os dados da sessão
// Remove todas as variáveis de sessão (como user_id, login_time, etc.)
// Isto efetivamente "desloga" o utilizador
session_destroy();

// =============================================
// REDIRECIONAR PARA A PÁGINA INICIAL
// =============================================

// header() envia um cabeçalho HTTP para o navegador
// Location: diz ao navegador para ir para outra página
// Redireciona o utilizador de volta para a página inicial (index.php)
header('Location: index.php');

// =============================================
// PARAR A EXECUÇÃO
// =============================================

// exit() para a execução do script imediatamente
// Garante que o redirecionamento acontece e nada mais é executado
// Isto é importante porque o PHP continuaria a executar o código
// mesmo depois do header() se não houvesse exit()
exit();
?>