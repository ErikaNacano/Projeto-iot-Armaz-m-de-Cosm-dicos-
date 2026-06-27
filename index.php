<?php
// =============================================
// INCLUSÃO E VERIFICAÇÃO DE AUTENTICAÇÃO
// =============================================

// Inclui o ficheiro 'funcoes.php' que contém todas as funções auxiliares
// O 'require_once' garante que o ficheiro é incluído uma única vez
// Se o ficheiro não existir, o PHP para a execução com erro fatal
require_once 'includes/funcoes.php';

// =============================================
// VERIFICAÇÃO DE AUTENTICAÇÃO
// =============================================

// Chama a função estaAutenticado() que verifica se o utilizador está logado
// Se estiver autenticado (sessão ativa), redireciona diretamente para o dashboard
// O utilizador não precisa ver a página inicial se já estiver logado
if (estaAutenticado()) {
    // header() envia um cabeçalho HTTP para o navegador
    // Location: diz ao navegador para ir para outra página
    header('Location: dashboard.php');
    // exit() para a execução do script imediatamente
    // Garante que o redirecionamento acontece e nada mais é executado
    exit();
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
    <!-- Suporta acentos, emojis, caracteres especiais -->
    <meta charset="UTF-8">
    
    <!-- Define a viewport para tornar a página responsiva em dispositivos móveis -->
    <!-- width=device-width = largura igual à do dispositivo -->
    <!-- initial-scale=1.0 = zoom inicial de 100% -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Título da página (aparece na aba do navegador) -->
    <title>Armázem de Cosmédicos - Skincare Inteligente</title>
    
    <!-- ========================================== -->
    <!-- CSS (Folhas de Estilo)                    -->
    <!-- ========================================== -->
    
    <!-- Bootstrap 5 - Framework CSS para layout responsivo -->
    <!-- href é o URL do CDN (Content Delivery Network) -->
    <!-- rel="stylesheet" indica que é uma folha de estilo -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS personalizado do projeto (estilos próprios) -->
    <link rel="stylesheet" href="css/estilo.css">
    
    <!-- ========================================== -->
    <!-- FAVICON (Ícone da página)                 -->
    <!-- ========================================== -->
    <!-- Ícone que aparece na aba do navegador -->
    <!-- data:image/svg+xml permite embutir um SVG diretamente no HTML -->
    <!-- <text y='.9em' font-size='90'>✨</text> desenha o emoji ✨ -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
</head>

<!-- ========================================== -->
<!-- CORPO DA PÁGINA (BODY)                    -->
<!-- ========================================== -->

<body class="page-home">
<!-- page-home = classe para estilos específicos da página inicial -->
    
    <!-- ========================================== -->
    <!-- CONTAINER CENTRALIZADO                     -->
    <!-- ========================================== -->
    <!-- container = contêiner centralizado do Bootstrap -->
    <!-- min-vh-100 = altura mínima de 100% da viewport (tela inteira) -->
    <!-- d-flex = display:flex (layout flexível) -->
    <!-- align-items-center = alinha verticalmente ao centro -->
    <div class="container min-vh-100 d-flex align-items-center">
        <!-- row = linha do grid do Bootstrap -->
        <!-- w-100 = largura 100% (para ocupar todo o container) -->
        <div class="row w-100">
            <!-- col-lg-8 offset-lg-2 = ocupa 8 colunas, centralizado (offset de 2 de cada lado) -->
            <!-- text-center = texto centralizado -->
            <div class="col-lg-8 offset-lg-2 text-center">
                
                <!-- ========================================== -->
                <!-- LOGO / TÍTULO PRINCIPAL                   -->
                <!-- ========================================== -->
                <!-- titulo-principal = classe com gradiente de cores -->
                <!-- display-2 = tamanho grande do Bootstrap -->
                <!-- mb-4 = margin-bottom: 1.5rem -->
                <h1 class="titulo-principal display-2 mb-4">✨ Armázem de Cosmédicos</h1>
                
                <!-- ========================================== -->
                <!-- SLOGAN / DESCRIÇÃO DO PROJETO             -->
                <!-- ========================================== -->
                <!-- slogan = classe com estilo específico -->
                <!-- mb-5 = margin-bottom: 3rem -->
                <p class="slogan mb-5">Estação IoT para monitorar e preservar seus cosméticos com inteligência</p>
                
                <!-- ========================================== -->
                <!-- BOTÃO ENTRAR (sozinho e centralizado)      -->
                <!-- ========================================== -->
                <!-- d-flex = display:flex -->
                <!-- justify-content-center = alinha ao centro -->
                <div class="d-flex justify-content-center">
                    <!-- btn-entrar = botão com gradiente roxo-rosa -->
                    <!-- href="login.php" = link para a página de login -->
                    <a href="login.php" class="btn-entrar">
                        🔐 Entrar
                    </a>
                </div>
                
                <!-- ========================================== -->
                <!-- CARDS DAS FUNCIONALIDADES (3 colunas)      -->
                <!-- ========================================== -->
                <!-- row = linha do grid -->
                <!-- mt-5 = margin-top: 3rem -->
                <!-- pt-4 = padding-top: 1.5rem -->
                <div class="row mt-5 pt-4">
                    
                    <!-- Card 1: Monitoramento -->
                    <!-- col-md-4 = 33.33% da largura em dispositivos médios -->
                    <!-- mb-3 = margin-bottom: 1rem -->
                    <div class="col-md-4 mb-3">
                        <!-- card-funcionalidade = card com estilo próprio -->
                        <div class="card-funcionalidade">
                            <h2>🌡️ Monitoramento</h2>
                            <p>Analisado em tempo real</p>
                        </div>
                    </div>
                    
                    <!-- Card 2: Histórico -->
                    <div class="col-md-4 mb-3">
                        <div class="card-funcionalidade">
                            <h2>📊 Histórico</h2>
                            <p>Acesso a dados passados dos sensores</p>
                        </div>
                    </div>
                    
                    <!-- Card 3: Webcam -->
                    <div class="col-md-4 mb-3">
                        <div class="card-funcionalidade">
                            <h2>📸​​ Webcam</h2>
                            <p>Registro dos produtos em imagens</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- ========================================== -->
    <!-- RODAPÉ FIXO NA PARTE DE BAIXO             -->
    <!-- ========================================== -->
    <!-- footer-glow = rodapé com efeito de brilho -->
    <footer class="footer-glow">
        <p>© T.I - <span>Armázem</span> - Projeto IoT</p>
    </footer>
</body>
</html>