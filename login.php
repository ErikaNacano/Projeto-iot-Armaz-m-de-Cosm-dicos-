<?php
/**
 * Página de Login - Armazém de Cosmédicos
 * Projeto IoT - Estação de Skincare Inteligente
 * 
 * Esta página permite que os utilizadores façam login no sistema
 * Utiliza sessões PHP para manter o estado de autenticação
 */

// =============================================
// INCLUSÃO E VERIFICAÇÃO DE AUTENTICAÇÃO
// =============================================

// Inclui o ficheiro 'funcoes.php' com todas as funções auxiliares
// O 'require_once' garante que o ficheiro é incluído apenas uma vez
require_once 'includes/funcoes.php';

// =============================================
// INICIALIZAÇÃO DE VARIÁVEIS
// =============================================

// $erro = variável para guardar mensagem de erro (string vazia inicialmente)
$erro = '';

// =============================================
// VERIFICAÇÃO DE AUTENTICAÇÃO PRÉVIA
// =============================================

// Chama a função estaAutenticado() para verificar se o utilizador já está logado
// Se já estiver autenticado, redireciona diretamente para o dashboard
// O utilizador não precisa ver a página de login novamente
if (estaAutenticado()) {
    // header() envia um cabeçalho HTTP para o navegador
    // Location: diz ao navegador para ir para outra página
    header('Location: dashboard.php');
    // exit() para a execução do script imediatamente
    exit();
}

// =============================================
// PROCESSAMENTO DO FORMULÁRIO DE LOGIN
// =============================================

// $_SERVER['REQUEST_METHOD'] contém o método HTTP usado (GET, POST, etc.)
// Verifica se o método é POST (o formulário foi submetido)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ===== OBTÉM OS DADOS DO FORMULÁRIO =====
    // $_POST é um array superglobal com os dados enviados no formulário
    // $username = nome do utilizador (campo 'username' do formulário)
    // Se não existir, usa '' (string vazia)
    $username = $_POST['username'] ?? '';
    
    // $password = senha (campo 'password' do formulário)
    $password = $_POST['password'] ?? '';
    
    // ===== CAMINHO DO FICHEIRO DE UTILIZADORES =====
    $usersFile = 'dados/users.txt';
    
    // ===== VERIFICA SE O FICHEIRO EXISTE =====
    // file_exists() retorna true se o ficheiro existe
    if (file_exists($usersFile)) {
        
        // ===== LÊ O FICHEIRO DE UTILIZADORES =====
        // file() lê o ficheiro e retorna um array com cada linha
        // FILE_IGNORE_NEW_LINES = remove a quebra de linha no final de cada linha
        // Ex: ["admin|hash1", "utilizador|hash2", ...]
        $users = file($usersFile, FILE_IGNORE_NEW_LINES);
        
        // ===== PERCORRE CADA UTILIZADOR =====
        // foreach = loop que percorre cada elemento do array
        foreach ($users as $user) {
            
            // ===== SEPARA NOME E HASH =====
            // explode() divide a string pelo separador '|'
            // Ex: "admin|$2y$10$..." → ['admin', '$2y$10$...']
            // list() atribui cada elemento a uma variável
            list($userName, $userHash) = explode('|', $user);
            
            // ===== VERIFICA CREDENCIAIS =====
            // Verifica se o nome coincide
            // E se a senha está correta (password_verify compara com o hash)
            if ($userName === $username && password_verify($password, $userHash)) {
                
                // ===== LOGIN BEM-SUCEDIDO =====
                // Guarda o nome do utilizador na sessão
                $_SESSION['user_id'] = $username;
                
                // Guarda a data/hora do login
                $_SESSION['login_time'] = date('Y-m-d H:i:s');
                
                // Redireciona para o dashboard
                header('Location: dashboard.php');
                exit();
            }
        }
    }
    
    // ===== LOGIN FALHOU =====
    // Se chegou aqui, o login falhou (credenciais incorretas ou ficheiro não encontrado)
    $erro = 'Usuário ou senha inválidos!';
}
?>

<!-- ========================================== -->
<!-- HTML DA PÁGINA                             -->
<!-- ========================================== -->

<!DOCTYPE html>
<!-- Define o tipo de documento como HTML5 -->
<html lang="pt">
<!-- lang="pt" define o idioma da página como português -->

<head>
    <!-- ========================================== -->
    <!-- CABEÇALHO (HEAD)                          -->
    <!-- ========================================== -->
    
    <!-- Define a codificação de caracteres como UTF-8 -->
    <meta charset="UTF-8">
    
    <!-- Define a viewport para tornar a página responsiva -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Título da página -->
    <title>Login - Armazém de Cosmédicos</title>
    
    <!-- ========================================== -->
    <!-- CSS (Folhas de Estilo)                    -->
    <!-- ========================================== -->
    
    <!-- Bootstrap 5 - Framework CSS para layout responsivo -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS personalizado do projeto -->
    <link rel="stylesheet" href="css/estilo.css">
    
    <!-- Favicon (ícone da página) -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
</head>

<!-- ========================================== -->
<!-- CORPO DA PÁGINA (BODY)                    -->
<!-- ========================================== -->
<!-- page-login = classe para estilos específicos da página de login -->
<body class="page-login">
    
    <!-- ========================================== -->
    <!-- CONTAINER CENTRALIZADO                     -->
    <!-- ========================================== -->
    <!-- container = contêiner centralizado do Bootstrap -->
    <!-- min-vh-100 = altura mínima de 100% da viewport -->
    <!-- d-flex = display:flex -->
    <!-- align-items-center = alinha verticalmente ao centro -->
    <!-- justify-content-center = alinha horizontalmente ao centro -->
    <div class="container min-vh-100 d-flex align-items-center justify-content-center">
        <div class="row w-100">
            <div class="col-12">
                
                <!-- ========================================== -->
                <!-- CARD DE LOGIN                            -->
                <!-- ========================================== -->
                <!-- card-login = card com estilo próprio -->
                <div class="card-login">
                    <!-- card-body = corpo do card com padding -->
                    <div class="card-body">
                        
                        <!-- Título -->
                        <h1 class="titulo-principal text-center mb-2">✨ Armazém de Cosmédicos</h1>
                        
                        <!-- Subtítulo -->
                        <h2 class="subtitulo-login text-center">Entrar na sua conta</h2>
                        
                        <!-- ========================================== -->
                        <!-- MENSAGEM DE ERRO (SE HOUVER)              -->
                        <!-- ========================================== -->
                        <?php if ($erro): ?>
                            <!-- alert-erro = estilo de erro (vermelho) -->
                            <div class="alert-erro mb-3">
                                ⚠️ <?php echo htmlspecialchars($erro); ?>
                            </div>
                        <?php endif; ?>
                        
                        <!-- ========================================== -->
                        <!-- FORMULÁRIO DE LOGIN                       -->
                        <!-- ========================================== -->
                        <!-- method="POST" = envia os dados via método POST -->
                        <!-- action não definido = envia para a mesma página -->
                        <form method="POST">
                            
                            <!-- Campo: Usuário -->
                            <div class="mb-3">
                                <!-- label = etiqueta do campo -->
                                <label for="username" class="form-label">👤 Usuário</label>
                                <!-- input = campo de texto -->
                                <!-- type="text" = campo de texto simples -->
                                <!-- class="form-control-login" = estilo personalizado -->
                                <!-- id="username" = identificador único -->
                                <!-- name="username" = nome do campo (usado no PHP) -->
                                <!-- placeholder = texto de exemplo -->
                                <!-- required = campo obrigatório -->
                                <!-- autofocus = foco automático ao carregar a página -->
                                <input 
                                    type="text" 
                                    class="form-control form-control-login" 
                                    id="username" 
                                    name="username" 
                                    placeholder="Digite seu usuário"
                                    required
                                    autofocus
                                >
                            </div>
                            
                            <!-- Campo: Senha -->
                            <div class="mb-3">
                                <label for="password" class="form-label">🔒 Senha</label>
                                <!-- type="password" = campo de senha (oculta o texto) -->
                                <input 
                                    type="password" 
                                    class="form-control form-control-login" 
                                    id="password" 
                                    name="password" 
                                    placeholder="Digite sua senha"
                                    required
                                >
                            </div>
                            
                            <!-- Botão Entrar -->
                            <!-- type="submit" = envia o formulário -->
                            <button type="submit" class="btn-entrar">
                                🔐 Entrar
                            </button>
                        </form>
                        
                        <!-- ========================================== -->
                        <!-- DIVISÓRIA COM "OU"                        -->
                        <!-- ========================================== -->
                        <div class="divisoria-botoes">
                            <!-- Linha esquerda -->
                            <span class="linha"></span>
                            <!-- Texto "ou" -->
                            <span class="ou">ou</span>
                            <!-- Linha direita -->
                            <span class="linha"></span>
                        </div>
                        
                        <!-- ========================================== -->
                        <!-- BOTÃO VOLTAR PARA O INDEX                 -->
                        <!-- ========================================== -->
                        <!-- btn-voltar = estilo de botão voltar -->
                        <!-- w-100 = largura 100% -->
                        <a href="index.php" class="btn-voltar w-100">
                            ← Voltar para a página inicial
                        </a>
                        
                        <!-- ========================================== -->
                        <!-- DICA DOS UTILIZADORES DISPONÍVEIS         -->
                        <!-- ========================================== -->
                        <!-- dica-usuarios = estilo com fundo transparente -->
                        <div class="dica-usuarios text-center">
                            <!-- Mostra os utilizadores disponíveis para teste -->
                            <p>👨‍💻 Usuários: <strong>admin</strong> / <strong>utilizador</strong> / <strong>usuario</strong></p>
                            <!-- Mostra a senha comum para todos -->
                            <p class="senha-dica">🔑 Senha: <strong>password</strong></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ========================================== -->
    <!-- RODAPÉ                                     -->
    <!-- ========================================== -->
    <footer class="footer-glow">
        <p>© 2026 - <span>Armazém de Cosmédicos</span> - Estação IoT para Skincare Inteligente</p>
    </footer>
</body>
</html>l>
 