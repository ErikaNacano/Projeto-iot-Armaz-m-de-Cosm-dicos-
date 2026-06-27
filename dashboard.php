<?php
// =============================================
// INCLUSÃO E VERIFICAÇÃO DE AUTENTICAÇÃO
// =============================================

// Inclui o ficheiro 'funcoes.php' que contém todas as funções auxiliares
// O 'require_once' garante que o ficheiro é incluído uma única vez
// Se o ficheiro não existir, o PHP para a execução com erro fatal
require_once 'includes/funcoes.php';

// Chama a função redirecionarSeNaoAutenticado() que verifica se o utilizador está logado
// Se não estiver autenticado, redireciona para a página de login
// Esta função está definida em funcoes.php
redirecionarSeNaoAutenticado();

// =============================================
// LEITURA DOS DADOS ATUAIS DOS SENSORES
// =============================================

// Chama a função lerValorAtual() para ler o valor da temperatura
// Passa o caminho do ficheiro onde os dados da temperatura são guardados
// Se o ficheiro não existir, a função retorna null
$temperatura = lerValorAtual('dados/temperatura.txt');

// Lê o valor atual da humidade do ficheiro
$humidade = lerValorAtual('dados/humidade.txt');

// Lê o valor atual da luminosidade (pode ser texto: FRACA, NORMAL, FORTE)
$luminosidade = lerValorAtual('dados/luminosidade.txt');

// =============================================
// CONTAGEM DE FOTOS DA WEBCAM
// =============================================

// Define o caminho da pasta onde as fotos são guardadas
$pasta_fotos = 'dados/webcam/';

// Inicializa a variável $total_fotos com zero
$total_fotos = 0;

// is_dir() verifica se a pasta existe
if (is_dir($pasta_fotos)) {
    // scandir() lista todos os ficheiros e pastas dentro da pasta
    // Ex: ['.', '..', 'webcam_20260626_103045.jpg', ...]
    $arquivos = scandir($pasta_fotos);
    
    // foreach percorre cada item da lista
    foreach ($arquivos as $arquivo) {
        // pathinfo() retorna informações sobre o caminho do ficheiro
        // PATHINFO_EXTENSION = extensão do ficheiro
        // Verifica se a extensão é 'jpg' (caso insensível)
        if (pathinfo($arquivo, PATHINFO_EXTENSION) === 'jpg') {
            $total_fotos++; // Incrementa o contador em 1
        }
    }
}

// =============================================
// LEITURA DOS ESTADOS DOS ATUADORES
// =============================================

// Chama a função lerEstadoAtuador() para ler o estado da luz
// Passa o caminho do ficheiro e o nome do atuador ('luz')
// Retorna 'VERDE', 'VERMELHO' ou null se não houver dados
$estadoLuz = lerEstadoAtuador('dados/atuadores.txt', 'luz');

// Lê o estado do ventilador ('ON' ou 'OFF')
$estadoVentilador = lerEstadoAtuador('dados/atuadores.txt', 'ventilador');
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
    
    <!-- Define a codificação de caracteres como UTF-8 (suporta acentos, emojis, etc.) -->
    <meta charset="UTF-8">
    
    <!-- Define a viewport para tornar a página responsiva em dispositivos móveis -->
    <!-- width=device-width = largura igual à do dispositivo -->
    <!-- initial-scale=1.0 = zoom inicial de 100% -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <!-- Título da página (aparece na aba do navegador) -->
    <title>Dashboard - Armazém de Cosmédicos</title>
    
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
<!-- class="page-dashboard" é usado para estilos específicos do dashboard -->
<body class="page-dashboard">
    
    <!-- Wrapper = contêiner flexível para o layout -->
    <!-- display: flex; flex-direction: column; min-height: 100vh -->
    <!-- Isto faz com que o footer fique sempre no fundo da página -->
    <div class="wrapper">
        
        <!-- ========================================== -->
        <!-- NAVBAR (BARRA DE NAVEGAÇÃO)                -->
        <!-- ========================================== -->
        <!-- navbar-custom = estilos personalizados -->
        <!-- navbar-expand = expande em telas grandes -->
        <!-- flex-shrink-0 = não encolhe -->
        <nav class="navbar navbar-custom navbar-expand flex-shrink-0">
            <div class="container">
                <!-- Logo / Nome do sistema -->
                <!-- fw-bold = texto em negrito (Bootstrap) -->
                <a class="navbar-brand fw-bold" href="index.php">✨ Armazém de Cosmédicos</a>
                
                <!-- Botões à direita -->
                <!-- d-flex = display:flex, gap-2 = espaçamento entre elementos -->
                <div class="d-flex gap-2 align-items-center">
                    
                    <!-- Nome do utilizador logado (vindo da sessão) -->
                    <span class="user-name">
                        <!-- Ícone de utilizador -->
                        <span class="user-icon">👤</span>
                        <!-- htmlspecialchars() converte caracteres especiais em entidades HTML -->
                        <!-- Isto previne ataques XSS (Cross-Site Scripting) -->
                        <?php echo htmlspecialchars($_SESSION['user_id']); ?>
                    </span>
                    
                    <!-- Botão para ver histórico -->
                    <!-- btn-nav-primary = estilo principal (roxo) -->
                    <a href="historico.php" class="btn-nav btn-nav-primary">📊 <span>Histórico</span></a>
                    
                    <!-- Botão para aceder à webcam -->
                    <a href="webcam.php" class="btn-nav btn-nav-primary">📷 Webcam</a>
                    
                    <!-- Botão para fazer logout (terminar sessão) -->
                    <!-- btn-nav-danger = estilo de perigo (vermelho) -->
                    <a href="logout.php" class="btn-nav btn-nav-danger">🚪 <span>Sair</span></a>
                </div>
            </div>
        </nav>

        <!-- ========================================== -->
        <!-- CONTEÚDO PRINCIPAL                         -->
        <!-- ========================================== -->
        <!-- container = contêiner centralizado do Bootstrap -->
        <!-- mt-4 = margin-top: 1.5rem (Bootstrap) -->
        <!-- style="flex: 1 0 auto; padding-bottom: 80px;" -->
        <!-- flex:1 = ocupa espaço disponível, padding-bottom = espaço para o footer -->
        <div class="container mt-4" style="flex: 1 0 auto; padding-bottom: 80px;">
            
            <!-- Título principal com gradiente -->
            <!-- text-center = centralizado -->
            <!-- mb-5 = margin-bottom: 3rem (Bootstrap) -->
            <h1 class="titulo-principal text-center mb-5">🏪 Armazém Inteligente</h1>
            
            <!-- ========================================== -->
            <!-- CARDS DOS SENSORES (4 colunas)             -->
            <!-- ========================================== -->
            <!-- row = linha do grid do Bootstrap -->
            <!-- g-4 = gap (espaçamento) entre colunas -->
            <div class="row g-4">
                
                <!-- ========================================== -->
                <!-- CARD: TEMPERATURA                         -->
                <!-- ========================================== -->
                <!-- col-6 = 50% da largura em dispositivos pequenos -->
                <!-- col-md-3 = 25% da largura em dispositivos médios e maiores -->
                <div class="col-6 col-md-3">
                    <!-- card-dashboard = estilo personalizado para cards -->
                    <!-- text-center = conteúdo centralizado -->
                    <div class="card card-dashboard text-center">
                        <!-- card-body = corpo do card (com padding) -->
                        <div class="card-body">
                            <!-- Ícone do sensor -->
                            <span class="card-icon">🌡️</span>
                            <!-- card-title = título do card -->
                            <h2 class="card-title">Temperatura</h2>
                            <!-- sensor-valor = estilo para os valores grandes -->
                            <!-- id="temperatura-valor" = usado pelo JavaScript para atualizar -->
                            <p class="sensor-valor" id="temperatura-valor">
                                <?php 
                                // is_numeric() verifica se $temperatura é um número
                                // Se for número, exibe o valor; senão exibe '--'
                                echo is_numeric($temperatura) ? $temperatura : '--'; 
                                ?>
                            </p>
                            <!-- text-muted = texto mais claro (cinza) -->
                            <p class="text-muted">
                                <!-- status-indicador = bolinha colorida (verde/amarelo/vermelho) -->
                                <!-- id="temperatura-status" = usado pelo JavaScript -->
                                <span class="status-indicador" id="temperatura-status"></span>
                                Nível de temperatura
                            </p>
                            <!-- Link para ver histórico deste sensor -->
                            <!-- btn-outline-primary = botão com borda roxa -->
                            <!-- btn-sm = botão pequeno -->
                            <a href="historico.php?sensor=temperatura" class="btn btn-outline-primary btn-sm">Ver Histórico</a>
                        </div>
                    </div>
                </div>
                
                <!-- ========================================== -->
                <!-- CARD: HUMIDADE                            -->
                <!-- ========================================== -->
                <div class="col-6 col-md-3">
                    <div class="card card-dashboard text-center">
                        <div class="card-body">
                            <span class="card-icon">💧</span>
                            <h2 class="card-title">Umidade</h2>
                            <p class="sensor-valor" id="humidade-valor">
                                <?php echo is_numeric($humidade) ? $humidade : '--'; ?>
                            </p>
                            <p class="text-muted">
                                <span class="status-indicador" id="humidade-status"></span>
                                Nível de Umidade
                            </p>
                            <a href="historico.php?sensor=humidade" class="btn btn-outline-primary btn-sm">Ver Histórico</a>
                        </div>
                    </div>
                </div>
                
                <!-- ========================================== -->
                <!-- CARD: LUMINOSIDADE                         -->
                <!-- ========================================== -->
                <div class="col-6 col-md-3">
                    <div class="card card-dashboard text-center">
                        <div class="card-body">
                            <span class="card-icon">☀️</span>
                            <h2 class="card-title">Luminosidade</h2>
                            <!-- Exibe a categoria (FRACA, NORMAL, FORTE) com emoji -->
                            <p class="sensor-valor" id="luminosidade-valor">
                                <?php
                                // Converte para maiúsculas e remove espaços em branco
                                // Se $luminosidade for null, usa '' (string vazia)
                                $cat = strtoupper(trim($luminosidade ?? ''));
                                // Array associativo com emojis para cada categoria
                                $icLuz = [
                                    'FRACA' => '🌑',   // Lua nova = pouca luz
                                    'NORMAL' => '🌤️', // Sol parcial = luz média
                                    'FORTE' => '☀️'   // Sol = muita luz
                                ];
                                // Verifica se a categoria existe no array
                                // Se existir, exibe emoji + categoria; senão exibe '--'
                                echo isset($icLuz[$cat]) ? $icLuz[$cat] . ' ' . $cat : '--';
                                ?>
                            </p>
                            <p class="text-muted">
                                <span class="status-indicador" id="luminosidade-status"></span>
                                Nível de luz
                            </p>
                            <a href="historico.php?sensor=luminosidade" class="btn btn-outline-primary btn-sm">Ver Histórico</a>
                        </div>
                    </div>
                </div>
                
                <!-- ========================================== -->
                <!-- CARD: PRODUTOS (CONTAGEM DE FOTOS)         -->
                <!-- ========================================== -->
                <div class="col-6 col-md-3">
                    <div class="card card-dashboard text-center">
                        <div class="card-body">
                            <span class="card-icon">🧴​</span>
                            <h2 class="card-title">Produtos</h2>
                            <!-- Exibe o número total de fotos -->
                            <!-- id="contador-fotos" = usado pelo JavaScript -->
                            <p class="sensor-valor" id="contador-fotos"><?php echo $total_fotos; ?></p>
                            <!-- id="texto-fotos" = usado pelo JavaScript -->
                            <p class="text-muted" id="texto-fotos">
                                <!-- status-fotos = indicador (verde se houver fotos, alerta se não) -->
                                <!-- Operador ternário: se $total_fotos > 0, classe 'status-ok', senão 'status-alerta' -->
                                <span class="status-indicador <?php echo ($total_fotos > 0) ? 'status-ok' : 'status-alerta'; ?>" id="status-fotos"></span>
                                <?php echo ($total_fotos > 0) ? 'Fotos capturadas' : 'Nenhuma foto ainda'; ?>
                            </p>
                            <a href="webcam.php" class="btn btn-outline-primary btn-sm">📷 Ver Webcam</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ========================================== -->
            <!-- CARDS DOS ATUADORES (2 colunas)            -->
            <!-- ========================================== -->
            <h2 class="titulo-principal text-center mt-5 mb-4" style="font-size: 2rem;">⚙️ Atuadores</h2>
            <!-- justify-content-center = centraliza os cards -->
            <div class="row g-4 justify-content-center">

                <!-- ========================================== -->
                <!-- CARD: LUZ                                  -->
                <!-- ========================================== -->
                <div class="col-6 col-md-3">
                    <div class="card card-dashboard text-center">
                        <div class="card-body">
                            <span class="card-icon">💡</span>
                            <h2 class="card-title">Luz</h2>
                            <!-- sensor-valor-atuador = estilo específico para atuadores -->
                            <p class="sensor-valor sensor-valor-atuador" id="luz-valor">
                                <?php
                                // Mapeia cada cor para um emoji (círculo colorido)
                                $corEmoji = [
                                    'VERMELHO' => '🔴', // Círculo vermelho
                                    'VERDE'    => '🟢', // Círculo verde
                                ];
                                // Se $estadoLuz existir, pega o emoji; senão usa ''
                                $emoji = $corEmoji[$estadoLuz] ?? '';
                                // htmlspecialchars() previne XSS
                                // Se $estadoLuz for null, usa '--'
                                echo $emoji . ' ' . htmlspecialchars($estadoLuz ?: '--');
                                ?>
                            </p>
                            <p class="text-muted">
                                <span class="status-indicador" id="luz-status"></span>
                                Estado atual
                            </p>
                            <a href="historico.php?atuador=luz" class="btn btn-outline-primary btn-sm">Ver Histórico</a>
                        </div>
                    </div>
                </div>

                <!-- ========================================== -->
                <!-- CARD: VENTILADOR                           -->
                <!-- ========================================== -->
                <div class="col-6 col-md-3">
                    <div class="card card-dashboard text-center">
                        <div class="card-body">
                            <span class="card-icon">🌀</span>
                            <h2 class="card-title">Ventilador</h2>
                            <p class="sensor-valor sensor-valor-atuador" id="ventilador-valor">
                                <?php
                                // Exibe o estado do ventilador (ON/OFF) ou '--' se não houver
                                echo htmlspecialchars($estadoVentilador ?: '--');
                                ?>
                            </p>
                            <p class="text-muted">
                                <span class="status-indicador" id="ventilador-status"></span>
                                Estado atual
                            </p>
                            <a href="historico.php?atuador=ventilador" class="btn btn-outline-primary btn-sm">Ver Histórico</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- FOOTER (RODAPÉ)                            -->
        <!-- ========================================== -->
        <footer class="footer-glow">
            <p>© 2026 - <span>Armazém de Cosmédicos</span> - Painel de Controlo</p>
        </footer>
    </div>

    <!-- ========================================== -->
    <!-- JAVASCRIPT - ATUALIZAÇÃO EM TEMPO REAL     -->
    <!-- ========================================== -->
    <script>
    // ============================================
    // FUNÇÃO PARA ATUALIZAR DADOS DOS SENSORES
    // ============================================
    // Esta função é chamada a cada 5 segundos para buscar dados atualizados
    // async/await para operações assíncronas (fetch)
    function atualizarDados() {
        // fetch() faz uma requisição HTTP para a API
        // O parâmetro é a URL com a ação 'ler_sensores'
        fetch('api.php?acao=ler_sensores')
            // .then() é executado quando a resposta chega
            // response.json() converte a resposta (JSON) para um objeto JavaScript
            .then(response => response.json())
            // .then() com os dados já convertidos
            .then(data => {
                // Verifica se a resposta indica sucesso
                if (data.sucesso) {
                    // Extrai os dados dos sensores
                    const sensores = data.dados;
                    
                    // ===== ATUALIZAR TEMPERATURA =====
                    // elementos.temperatura é a referência ao elemento HTML
                    if (elementos.temperatura) {
                        // Se o sensor não for null, usa o valor; senão usa '--'
                        const temp = sensores.temperatura !== null ? sensores.temperatura : '--';
                        // textContent altera o texto do elemento
                        elementos.temperatura.textContent = temp;
                        // Atualiza o indicador de status (verde/amarelo/vermelho)
                        // Parâmetros: sensor, valor, mínimo ideal, máximo ideal
                        atualizarStatusSensor('temperatura', sensores.temperatura, 18, 22);
                    }
                    
                    // ===== ATUALIZAR UMIDADE =====
                    if (elementos.humidade) {
                        const hum = sensores.humidade !== null ? sensores.humidade : '--';
                        elementos.humidade.textContent = hum;
                        // Intervalo ideal para humidade: 40% a 60%
                        atualizarStatusSensor('humidade', sensores.humidade, 40, 60);
                    }
                    
                    // ===== ATUALIZAR LUMINOSIDADE =====
                    if (elementos.luminosidade) {
                        // Converte para maiúsculas
                        const cat = (sensores.luminosidade || '').toUpperCase();
                        // Emojis para cada categoria
                        const icones = { 'FRACA': '🌑', 'NORMAL': '🌤️', 'FORTE': '☀️' };
                        // Se a categoria existir, exibe emoji + categoria; senão '--'
                        elementos.luminosidade.textContent = cat ? (icones[cat] || '') + ' ' + cat : '--';
                        
                        // Indicador de estado específico para luminosidade
                        const luzStatus = document.getElementById('luminosidade-status');
                        if (luzStatus) {
                            // NORMAL = ok (verde)
                            if (cat === 'NORMAL') luzStatus.className = 'status-indicador status-ok';
                            // FRACA ou FORTE = alerta (amarelo)
                            else if (cat === 'FRACA' || cat === 'FORTE') luzStatus.className = 'status-indicador status-alerta';
                            // Outro = perigo (vermelho)
                            else luzStatus.className = 'status-indicador status-perigo';
                        }
                    }
                }
            })
            // .catch() é executado se houver erro na requisição
            .catch(error => {
                // Mostra o erro no console (para depuração)
                console.error('Erro ao atualizar sensores:', error);
            });

        // Também atualizar os estados dos atuadores
        atualizarAtuadores();
    }

    // ============================================
    // ELEMENTOS DO DOM (Document Object Model)
    // ============================================
    // Guarda referências aos elementos HTML que serão atualizados
    // document.getElementById() procura um elemento pelo seu id
    const elementos = {
        temperatura: document.getElementById('temperatura-valor'),
        humidade: document.getElementById('humidade-valor'),
        luminosidade: document.getElementById('luminosidade-valor')
    };

    // ============================================
    // FUNÇÃO PARA ATUALIZAR STATUS DOS SENSORES
    // ============================================
    // Define a cor do indicador com base no valor vs intervalo ideal
    function atualizarStatusSensor(sensor, valor, min, max) {
        // Procura o elemento de status (bolinha)
        const statusEl = document.getElementById(sensor + '-status');
        // Se o elemento não existir, sai da função
        if (!statusEl) return;
        
        // Se não há valor, mostra perigo (vermelho)
        if (valor === null || valor === '') {
            // className substitui todas as classes do elemento
            statusEl.className = 'status-indicador status-perigo';
            return;
        }
        
        // parseFloat() converte string para número decimal
        // Ex: "23.5" → 23.5
        const num = parseFloat(valor);
        
        // Se o valor está dentro do intervalo ideal
        if (num >= min && num <= max) {
            statusEl.className = 'status-indicador status-ok'; // Verde
        } 
        // Se o valor está ligeiramente acima do máximo (até 120% do máximo)
        else if (num > max && num <= max * 1.2) {
            statusEl.className = 'status-indicador status-alerta'; // Amarelo
        } 
        // Caso contrário (muito acima ou abaixo)
        else {
            statusEl.className = 'status-indicador status-perigo'; // Vermelho
        }
    }

    // ============================================
    // FUNÇÃO PARA ATUALIZAR ATUADORES
    // ============================================
    function atualizarAtuadores() {
        // ===== BUSCAR ESTADO DA LUZ =====
        // Faz requisição para ler o estado do atuador 'luz'
        fetch('api.php?acao=ler_atuador&atuador=luz')
            .then(response => response.json())
            .then(data => {
                if (data.sucesso) {
                    // Referências aos elementos HTML
                    const luzEl = document.getElementById('luz-valor');
                    const luzStatus = document.getElementById('luz-status');
                    
                    if (luzEl) {
                        // Emojis para cada estado
                        const emojis = {
                            'VERMELHO': '🔴',
                            'VERDE': '🟢'
                        };
                        // Pega o emoji correspondente ou '' se não existir
                        const emoji = emojis[data.estado] || '';
                        // Atualiza o texto: emoji + estado (ou '--' se não houver)
                        luzEl.textContent = emoji + ' ' + (data.estado || '--');
                    }
                    
                    if (luzStatus) {
                        // Se o estado é VERDE, mostra ok; senão mostra perigo
                        if (data.estado === 'VERDE') luzStatus.className = 'status-indicador status-ok';
                        else luzStatus.className = 'status-indicador status-perigo';
                    }
                }
            })
            .catch(error => console.error('Erro ao buscar luz:', error));

        // ===== BUSCAR ESTADO DO VENTILADOR =====
        fetch('api.php?acao=ler_atuador&atuador=ventilador')
            .then(response => response.json())
            .then(data => {
                if (data.sucesso) {
                    const ventEl = document.getElementById('ventilador-valor');
                    const ventStatus = document.getElementById('ventilador-status');
                    
                    if (ventEl) {
                        ventEl.textContent = data.estado || '--';
                    }
                    
                    if (ventStatus) {
                        // ON = ok (verde), OFF = perigo (vermelho)
                        if (data.estado === 'ON') ventStatus.className = 'status-indicador status-ok';
                        else ventStatus.className = 'status-indicador status-perigo';
                    }
                }
            })
            .catch(error => console.error('Erro ao buscar ventilador:', error));
    }

    // ============================================
    // FUNÇÃO PARA ATUALIZAR CONTADOR DE FOTOS
    // ============================================
    function atualizarContadorFotos() {
        // Faz requisição para contar as fotos
        fetch('api.php?acao=contar_fotos')
            .then(response => response.json())
            .then(data => {
                if (data.sucesso) {
                    // Referências aos elementos
                    const contador = document.getElementById('contador-fotos');
                    const status = document.getElementById('status-fotos');
                    const texto = document.getElementById('texto-fotos');
                    
                    if (contador) {
                        contador.textContent = data.total; // Atualiza o número
                    }
                    
                    if (status && texto) {
                        if (data.total > 0) {
                            // Se há fotos, mostra verde e mensagem "Fotos capturadas"
                            status.className = 'status-indicador status-ok';
                            texto.innerHTML = '<span class="status-indicador status-ok" id="status-fotos"></span> Fotos capturadas';
                        } else {
                            // Se não há fotos, mostra amarelo e mensagem "Nenhuma foto ainda"
                            status.className = 'status-indicador status-alerta';
                            texto.innerHTML = '<span class="status-indicador status-alerta" id="status-fotos"></span> Nenhuma foto ainda';
                        }
                    }
                }
            })
            .catch(error => {
                console.error('Erro ao atualizar contador:', error);
            });
    }

    // ============================================
    // INICIAR ATUALIZAÇÃO AUTOMÁTICA
    // ============================================
    
    // setInterval() executa uma função repetidamente a cada X milissegundos
    // Atualizar sensores a cada 5 segundos (5000 ms)
    setInterval(atualizarDados, 5000);
    
    // Atualizar contador de fotos a cada 10 segundos (10000 ms)
    setInterval(atualizarContadorFotos, 10000);
    
    // addEventListener() executa quando um evento ocorre
    // 'DOMContentLoaded' = quando o HTML está completamente carregado
    document.addEventListener('DOMContentLoaded', function() {
        // Atualiza os dados ao carregar a página
        atualizarDados();
        atualizarContadorFotos();
    });
    
    // 'visibilitychange' = quando a visibilidade da página muda (aba ativa/inativa)
    document.addEventListener('visibilitychange', function() {
        // Se a página não está escondida (ou seja, está visível)
        if (!document.hidden) {
            // Atualiza os dados ao voltar para a aba
            atualizarDados();
            atualizarContadorFotos();
        }
    });
    </script>
</body>
</html>