<?php
// =============================================
// INCLUSÃO E VERIFICAÇÃO DE AUTENTICAÇÃO
// =============================================

// Inclui o ficheiro de funções auxiliares
require_once 'includes/funcoes.php';

// Verifica se o utilizador está autenticado
// Se não estiver, redireciona para o login
redirecionarSeNaoAutenticado();

// =============================================
// CONFIGURAÇÃO DO MODO DE VISUALIZAÇÃO
// =============================================

// $_GET['modo'] = parâmetro da URL que define o modo
// Se não existir, usa 'sensor' como padrão
// 'sensor' = mostra dados de sensores (temperatura, humidade, etc.)
// 'atuador' = mostra dados de atuadores (luz, ventilador, etc.)
$modo = $_GET['modo'] ?? 'sensor';

// Sensor selecionado (padrão: temperatura)
$sensorSelecionado = $_GET['sensor'] ?? 'temperatura';

// Atuador selecionado (padrão: luz)
$atuadorSelecionado = $_GET['atuador'] ?? 'luz';

// =============================================
// INICIALIZAÇÃO DE VARIÁVEIS
// =============================================

// $historico = array que vai guardar os dados do histórico
$historico = [];

// $eLuminosidadeCategoria = flag (bandeira) para luminosidade (dados categóricos)
// true = os dados são categóricos (FORTE/NORMAL/FRACA)
// false = os dados são numéricos
$eLuminosidadeCategoria = false;

// $eAtuador = flag para modo atuador
// true = estamos a ver histórico de atuadores
// false = estamos a ver histórico de sensores
$eAtuador = ($modo === 'atuador');

// =============================================
// MODO SENSOR - CARREGAR DADOS
// =============================================
// Se NÃO for modo atuador, é modo sensor
if (!$eAtuador) {
    // ===== SWITCH PARA CADA SENSOR =====
    switch ($sensorSelecionado) {
        
        // ===== CASO: TEMPERATURA =====
        case 'temperatura':
            // lerHistorico() lê os dados do ficheiro
            $historico = lerHistorico('dados/temperatura.txt');
            // Configurações para exibição
            $titulo = 'Histórico de Temperatura';
            $icone = '🌡️';
            $unidade = '°C';
            $corGrafico = 'rgba(108, 60, 225, 0.8)'; // Roxo
            $corFundo = 'rgba(108, 60, 225, 0.1)';   // Roxo transparente
            break; // Sai do switch
            
        // ===== CASO: HUMIDADE =====
        case 'humidade':
            $historico = lerHistorico('dados/humidade.txt');
            $titulo = 'Histórico de Umidade';
            $icone = '💧';
            $unidade = '%';
            $corGrafico = 'rgba(16, 185, 129, 0.8)'; // Verde
            $corFundo = 'rgba(16, 185, 129, 0.1)';
            break; // Sai do switch
            
        // ===== CASO: LUMINOSIDADE =====
        case 'luminosidade':
            $historico = lerHistorico('dados/luminosidade.txt');
            $titulo = 'Histórico de Luminosidade';
            $icone = '☀️';
            $unidade = '';
            $corGrafico = 'rgba(245, 158, 11, 0.8)'; // Laranja
            $corFundo = 'rgba(245, 158, 11, 0.1)';
            // Define a flag como true (dados categóricos)
            $eLuminosidadeCategoria = true;
            break; // Sai do switch
            
        // ===== CASO PADRÃO (FALLBACK) =====
        default:
            // Se o sensor não for reconhecido, usa temperatura como fallback
            $sensorSelecionado = 'temperatura';
            $historico = lerHistorico('dados/temperatura.txt');
            $titulo = 'Histórico de Temperatura';
            $icone = '🌡️';
            $unidade = '°C';
            $corGrafico = 'rgba(108, 60, 225, 0.8)';
            $corFundo = 'rgba(108, 60, 225, 0.1)';
    }
} 

// =============================================
// MODO ATUADOR - CARREGAR DADOS
// =============================================
else {
    // ===== SWITCH PARA CADA ATUADOR =====
    switch ($atuadorSelecionado) {
        
        // ===== CASO: LUZ =====
        case 'luz':
            // lerHistoricoAtuador() lê o histórico do atuador
            $historico = lerHistoricoAtuador('dados/atuadores.txt', 'luz');
            $titulo = 'Histórico da Luz';
            $icone = '💡';
            $corGrafico = 'rgba(245, 158, 11, 0.8)';
            $corFundo = 'rgba(245, 158, 11, 0.1)';
            break; // Sai do switch
            
        // ===== CASO: VENTILADOR =====
        case 'ventilador':
            $historico = lerHistoricoAtuador('dados/atuadores.txt', 'ventilador');
            $titulo = 'Histórico do Ventilador';
            $icone = '🌀';
            $corGrafico = 'rgba(16, 185, 129, 0.8)';
            $corFundo = 'rgba(16, 185, 129, 0.1)';
            break; // Sai do switch
            
        // ===== CASO PADRÃO (FALLBACK) =====
        default:
            $atuadorSelecionado = 'luz';
            $historico = lerHistoricoAtuador('dados/atuadores.txt', 'luz');
            $titulo = 'Histórico da Luz';
            $icone = '💡';
            $corGrafico = 'rgba(245, 158, 11, 0.8)';
            $corFundo = 'rgba(245, 158, 11, 0.1)';
    }
}
?>

<!-- ========================================== -->
<!-- HTML DA PÁGINA                             -->
<!-- ========================================== -->

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Histórico - Armazém de Cosmédicos</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/estilo.css">
    <!-- Chart.js para criar gráficos interativos -->
    <!-- CDN (Content Delivery Network) para carregar a biblioteca -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
    <style>
        /* ========================================== */
        /* ESTILOS ESPECÍFICOS DA PÁGINA              */
        /* ========================================== */
        
        /* Grupo de botões (flexível e com espaçamento) */
        .grupo-botoes { 
            display: flex;          /* Layout flexível */
            flex-wrap: wrap;        /* Quebra de linha em telas pequenas */
            gap: 10px;             /* Espaçamento entre botões */
            justify-content: flex-end; /* Alinha à direita */
        }
        
        /* Rótulo dos grupos */
        .grupo-label { 
            font-size: 0.75rem;     /* Tamanho pequeno */
            color: #6a6a8a;         /* Cor cinza escuro */
            font-weight: 600;       /* Negrito */
            letter-spacing: 0.5px;  /* Espaçamento entre letras */
            margin-bottom: 4px;     /* Espaço abaixo */
            display: block;         /* Ocupa toda a largura */
        }
        
        /* Grupos de botões de sensores e atuadores */
        .btn-group-sensores, .btn-group-atuadores { 
            display: flex; 
            flex-wrap: wrap; 
            gap: 5px; 
        }
        
        /* Responsivo: em telas pequenas, centraliza os botões */
        @media (max-width: 768px) { 
            .grupo-botoes { 
                justify-content: center; 
                margin-top: 15px; 
            } 
        }
    </style>
</head>

<body class="page-historico">
    
    <!-- ========================================== -->
    <!-- NAVBAR                                     -->
    <!-- ========================================== -->
    <nav class="navbar navbar-custom navbar-expand flex-shrink-0">
        <div class="container">
            <!-- Link para o dashboard -->
            <a class="navbar-brand fw-bold" href="dashboard.php">✨ Armazém Inteligente</a>
            <div class="d-flex gap-2 align-items-center">
                <!-- Botão "Voltar" para o dashboard -->
                <a href="dashboard.php" class="btn-nav btn-nav-secondary">← <span>Voltar</span></a>
                <!-- Botão "Sair" (logout) -->
                <a href="logout.php" class="btn-nav btn-nav-danger">🚪 <span>Sair</span></a>
            </div>
        </div>
    </nav>

    <!-- ========================================== -->
    <!-- CONTEÚDO PRINCIPAL                         -->
    <!-- ========================================== -->
    <!-- container = centraliza o conteúdo -->
    <!-- mt-4 = margem superior -->
    <!-- style="flex: 1 0 auto; padding-bottom: 80px;" = espaço para o footer -->
    <div class="container mt-4" style="flex: 1 0 auto; padding-bottom: 80px;">
        
        <!-- ========================================== -->
        <!-- CABEÇALHO COM TÍTULO E BOTÕES              -->
        <!-- ========================================== -->
        <!-- d-flex = display:flex -->
        <!-- flex-wrap = quebra de linha -->
        <!-- justify-content-between = espaço entre título e botões -->
        <!-- align-items-center = alinhamento vertical -->
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <!-- Título (ícone + texto) -->
            <h1 class="titulo-principal"><?php echo $icone . ' ' . $titulo; ?></h1>
            
            <!-- ===== BOTÕES DE SELEÇÃO ===== -->
            <div class="grupo-botoes">
                <!-- Grupo de Sensores -->
                <div>
                    <div class="btn-group-sensores">
                        <!-- Link para temperatura -->
                        <!-- ?modo=sensor&sensor=temperatura = parâmetros da URL -->
                        <!-- class="active" se este sensor estiver selecionado -->
                        <a href="?modo=sensor&sensor=temperatura" class="btn-sensor <?php echo (!$eAtuador && $sensorSelecionado == 'temperatura') ? 'active' : ''; ?>">🌡️ Temp.</a>
                        <!-- Link para humidade -->
                        <a href="?modo=sensor&sensor=humidade" class="btn-sensor <?php echo (!$eAtuador && $sensorSelecionado == 'humidade') ? 'active' : ''; ?>">💧 Umidade</a>
                        <!-- Link para luminosidade -->
                        <a href="?modo=sensor&sensor=luminosidade" class="btn-sensor <?php echo (!$eAtuador && $sensorSelecionado == 'luminosidade') ? 'active' : ''; ?>">☀️ Lumin.</a>
                    </div>
                </div>
                
                <!-- Grupo de Atuadores -->
                <div>
                    <div class="btn-group-atuadores">
                        <!-- Link para luz -->
                        <a href="?modo=atuador&atuador=luz" class="btn-sensor <?php echo ($eAtuador && $atuadorSelecionado == 'luz') ? 'active' : ''; ?>">💡 Luz</a>
                        <!-- Link para ventilador -->
                        <a href="?modo=atuador&atuador=ventilador" class="btn-sensor <?php echo ($eAtuador && $atuadorSelecionado == 'ventilador') ? 'active' : ''; ?>">🌀 Ventilador</a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- ========================================== -->
        <!-- GRÁFICO                                   -->
        <!-- ========================================== -->
        <!-- if (!empty($historico)): só mostra se houver dados -->
        <?php if (!empty($historico)): ?>
        <!-- card-grafico = card com estilo para gráfico -->
        <div class="card card-grafico mb-4">
            <div class="card-body">
                <!-- Título do gráfico -->
                <h2 class="card-title text-center mb-3" style="color: #4a4a6a; font-weight: 600;">
                    <?php 
                    // Se for luminosidade (categórica) ou atuador, mostra "Distribuição por Estado"
                    // Senão, mostra "Evolução dos Dados"
                    echo ($eLuminosidadeCategoria || $eAtuador) ? '📊 Distribuição por Estado' : '📈 Evolução dos Dados'; 
                    ?>
                </h2>
                <!-- grafico-wrapper = contêiner para o gráfico (altura fixa) -->
                <div class="grafico-wrapper">
                    <!-- Canvas = elemento HTML para desenhar com JavaScript -->
                    <!-- id="graficoHistorico" = usado pelo Chart.js -->
                    <canvas id="graficoHistorico"></canvas>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- ========================================== -->
        <!-- TABELA DE REGISTOS                         -->
        <!-- ========================================== -->
        <div class="card card-tabela">
            <div class="card-body">
                <h2 class="card-title mb-3" style="color: #4a4a6a; font-weight: 600;">
                    📋 Registros
                    <!-- Badge = etiqueta com contagem -->
                    <span class="badge" style="background: linear-gradient(135deg, #6C3CE1, #E9407A); color: white; font-size: 0.8rem;">
                        <?php echo count($historico); ?> registros
                    </span>
                </h2>
                
                <!-- ===== VERIFICA SE HÁ DADOS ===== -->
                <?php if (empty($historico)): ?>
                    <!-- Mensagem quando não há dados -->
                    <!-- alert-info = estilo informativo (azul claro) -->
                    <div class="alert alert-info text-center" style="border-radius: 16px; border: none; background: rgba(108, 60, 225, 0.05); color: #6C3CE1;">
                        ⏳ Nenhum dado registrado ainda!
                    </div>
                <?php else: ?>
                    <!-- ===== TABELA COM OS DADOS ===== -->
                    <!-- table-responsive = tabela com scroll horizontal em telas pequenas -->
                    <div class="table-responsive">
                        <!-- table-historico = estilo personalizado -->
                        <table class="table table-historico">
                            <!-- thead = cabeçalho da tabela -->
                            <thead>
                                <tr>
                                    <th>📅 Data/Hora</th>
                                    <th>📊 <?php echo $eAtuador ? 'Estado' : 'Valor'; ?></th>
                                </tr>
                            </thead>
                            <!-- tbody = corpo da tabela (dados) -->
                            <tbody>
                                <?php 
                                // array_reverse() inverte a ordem do array
                                // Assim os registos mais recentes aparecem primeiro
                                foreach (array_reverse($historico) as $item): 
                                    // Obtém o valor ou estado (maiúsculas)
                                    // Se for sensor, usa 'valor'; se for atuador, usa 'estado'
                                    $val = strtoupper(trim($item['valor'] ?? $item['estado'] ?? ''));
                                ?>
                                <tr>
                                    <!-- Data/Hora -->
                                    <td><?php echo htmlspecialchars($item['data']); ?></td>
                                    <td>
                                        <?php 
                                        // ==========================================
                                        // BADGES PARA ATUADORES
                                        // ==========================================
                                        if ($eAtuador) {
                                            // Classe padrão do badge
                                            $corEstado = 'badge-valor';
                                            
                                            // ===== LUZ =====
                                            if ($atuadorSelecionado === 'luz') {
                                                // VERDE = ON (verde)
                                                if ($val === 'VERDE') $corEstado = 'badge-valor-on';
                                                // VERMELHO = OFF (cinza)
                                                elseif ($val === 'VERMELHO') $corEstado = 'badge-valor-off';
                                            } 
                                            // ===== VENTILADOR =====
                                            else {
                                                // ON = verde
                                                if ($val === 'ON') $corEstado = 'badge-valor-on';
                                                // OFF = cinza
                                                elseif ($val === 'OFF') $corEstado = 'badge-valor-off';
                                            }
                                        ?>
                                            <!-- badge-valor = estilo do badge -->
                                            <span class="badge-valor <?php echo $corEstado; ?>">
                                                <?php echo htmlspecialchars($val); ?>
                                            </span>
                                        <?php 
                                        } 
                                        // ==========================================
                                        // BADGES PARA LUMINOSIDADE (categórica)
                                        // ==========================================
                                        elseif ($eLuminosidadeCategoria) {
                                            // Emojis para cada categoria
                                            $icLuz = [
                                                'FORTE' => '☀️',   // Sol
                                                'NORMAL' => '🌤️',  // Sol parcial
                                                'FRACA' => '🌑'     // Lua
                                            ];
                                            // Cores: FORTE = verde, NORMAL = roxo, FRACA = cinza
                                            $clLuz = [
                                                'FORTE' => 'badge-valor-on',   // Verde
                                                'NORMAL' => 'badge-valor',     // Roxo
                                                'FRACA' => 'badge-valor-off'   // Cinza
                                            ];
                                            // Pega o emoji ou ❓ se não existir
                                            $ic = $icLuz[$val] ?? '❓';
                                            // Pega a classe ou 'badge-valor' se não existir
                                            $cl = $clLuz[$val] ?? 'badge-valor';
                                        ?>
                                            <span class="badge-valor <?php echo $cl; ?>">
                                                <?php echo $ic . ' ' . htmlspecialchars($val); ?>
                                            </span>
                                        <?php 
                                        } 
                                        // ==========================================
                                        // BADGES PARA SENSORES NUMÉRICOS
                                        // ==========================================
                                        else { ?>
                                            <span class="badge-valor">
                                                <?php echo htmlspecialchars($item['valor']); ?>
                                            </span>
                                        <?php } ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- ========================================== -->
    <!-- FOOTER                                     -->
    <!-- ========================================== -->
    <footer class="footer-glow">
        <p>© 2026 - <span>Armazém de Cosmédicos</span> - Dados históricos</p>
    </footer>

    <!-- ========================================== -->
    <!-- JAVASCRIPT - GRÁFICOS COM CHART.JS        -->
    <!-- ========================================== -->
    <?php if (!empty($historico)): ?>
    <script>
        // ============================================
        // QUANDO O DOM ESTIVER CARREGADO
        // ============================================
        document.addEventListener('DOMContentLoaded', function() {
            <?php 
            // ==========================================
            // GRÁFICO DE BARRAS (Atuadores ou Luminosidade)
            // ==========================================
            // Se for atuador OU luminosidade (dados categóricos)
            if ($eAtuador || $eLuminosidadeCategoria): 
                // ===== CONTAGEM DE OCORRÊNCIAS =====
                $contagem = [];
                foreach ($historico as $item) {
                    // Pega o valor ou estado
                    $key = strtoupper(trim($item['valor'] ?? $item['estado'] ?? ''));
                    // Se a chave não existe no array, inicializa com 0
                    if (!isset($contagem[$key])) $contagem[$key] = 0;
                    // Incrementa a contagem
                    $contagem[$key]++;
                }

                // ===== FORÇA ORDEM PARA LUMINOSIDADE =====
                // FORTE -> NORMAL -> FRACA
                if ($eLuminosidadeCategoria) {
                    $ordenado = [];
                    // Percorre na ordem desejada
                    foreach (['FORTE', 'NORMAL', 'FRACA'] as $cat) {
                        // Se a categoria existe, adiciona ao array ordenado
                        if (isset($contagem[$cat])) $ordenado[$cat] = $contagem[$cat];
                    }
                    $contagem = $ordenado;
                }
                // ===== FORÇA ORDEM PARA LUZ =====
                // VERDE -> VERMELHO
                elseif ($eAtuador && $atuadorSelecionado === 'luz') {
                    $ordenado = [];
                    foreach (['VERDE', 'VERMELHO'] as $cat) {
                        if (isset($contagem[$cat])) $ordenado[$cat] = $contagem[$cat];
                    }
                    $contagem = $ordenado;
                }
                // ===== FORÇA ORDEM PARA VENTILADOR =====
                // ON -> OFF
                elseif ($eAtuador && $atuadorSelecionado === 'ventilador') {
                    $ordenado = [];
                    foreach (['ON', 'OFF'] as $cat) {
                        if (isset($contagem[$cat])) $ordenado[$cat] = $contagem[$cat];
                    }
                    $contagem = $ordenado;
                }

                // ===== PREPARA ARRAYS PARA O GRÁFICO =====
                $labels = [];  // Rótulos (categorias)
                $data = [];    // Dados (contagens)
                $cores = [];   // Cores de preenchimento
                $border = [];  // Cores da borda

                // Percorre cada categoria e sua contagem
                foreach ($contagem as $key => $count) {
                    $labels[] = $key;      // Adiciona o rótulo
                    $data[] = $count;      // Adiciona o valor
                    
                    // ===== DEFINE AS CORES =====
                    // LUZ E LUMINOSIDADE: VERDE/FORTE = Bom | VERMELHO/FRACA = Ruim
                    if ($key === 'VERDE' || $key === 'FORTE') {
                        $cores[] = 'rgba(16, 185, 129, 0.75)'; // Verde
                        $border[] = 'rgba(16, 185, 129, 1)';
                    } elseif ($key === 'VERMELHO' || $key === 'FRACA') {
                        $cores[] = 'rgba(239, 68, 68, 0.75)'; // Vermelho
                        $border[] = 'rgba(239, 68, 68, 1)';
                    } 
                    // VENTILADOR
                    elseif ($key === 'ON') {
                        $cores[] = 'rgba(16, 185, 129, 0.75)'; // Verde
                        $border[] = 'rgba(16, 185, 129, 1)';
                    } elseif ($key === 'OFF') {
                        $cores[] = 'rgba(239, 68, 68, 0.75)'; // Vermelho
                        $border[] = 'rgba(239, 68, 68, 1)';
                    }
                    // NORMAL (Luminosidade)
                    elseif ($key === 'NORMAL') {
                        $cores[] = 'rgba(245, 158, 11, 0.75)'; // Amarelo
                        $border[] = 'rgba(245, 158, 11, 1)';
                    } else {
                        $cores[] = 'rgba(108, 60, 225, 0.75)'; // Roxo (fallback)
                        $border[] = 'rgba(108, 60, 225, 1)';
                    }
                }
            ?>
            // ===== CRIA O GRÁFICO DE BARRAS =====
            // Obtém o contexto do canvas (2D = desenho 2D)
            const ctx = document.getElementById('graficoHistorico').getContext('2d');
            
            // Cria uma nova instância do Chart.js
            new Chart(ctx, {
                // type = tipo de gráfico: 'bar' = barras
                type: 'bar',
                data: {
                    // labels = categorias no eixo X
                    labels: <?php echo json_encode($labels); ?>,
                    datasets: [{
                        label: 'Ocorrências',
                        data: <?php echo json_encode($data); ?>,
                        backgroundColor: <?php echo json_encode($cores); ?>,
                        borderColor: <?php echo json_encode($border); ?>,
                        borderWidth: 2,          // Espessura da borda
                        borderRadius: 10,        // Cantos arredondados
                        borderSkipped: false     // Arredonda todos os cantos
                    }]
                },
                options: {
                    responsive: true,             // Adapta ao tamanho do container
                    maintainAspectRatio: false,   // Não mantém proporção fixa
                    plugins: { 
                        legend: { display: false } // Esconde a legenda
                    },
                    scales: { 
                        y: { 
                            beginAtZero: true,    // Começa do zero
                            ticks: { stepSize: 1 } // Passo de 1 em 1 (contagens inteiras)
                        }, 
                        x: { 
                            grid: { display: false }, // Esconde as linhas do grid
                            ticks: { 
                                font: { size: 13, weight: 'bold' } // Rótulos em negrito
                            }
                        } 
                    }
                }
            });
            
            <?php 
            // ==========================================
            // GRÁFICO DE LINHA (Sensores Numéricos)
            // ==========================================
            else:
                // ===== EXTRAI DADOS NUMÉRICOS =====
                $valores = [];
                $datas = [];
                foreach ($historico as $item) {
                    // filter_var() com FILTER_SANITIZE_NUMBER_FLOAT extrai apenas números
                    // FILTER_FLAG_ALLOW_FRACTION permite o ponto decimal
                    // Ex: "23.5°C" → 23.5
                    $num = (float)filter_var(
                        $item['valor'], 
                        FILTER_SANITIZE_NUMBER_FLOAT, 
                        FILTER_FLAG_ALLOW_FRACTION
                    );
                    $valores[] = $num;
                    $datas[] = $item['data'];
                }
            ?>
            // ===== CRIA O GRÁFICO DE LINHA =====
            const dados = <?php echo json_encode(['valores' => $valores, 'datas' => $datas]); ?>;
            const ctx = document.getElementById('graficoHistorico').getContext('2d');
            
            new Chart(ctx, {
                // type = 'line' = gráfico de linha
                type: 'line',
                data: {
                    labels: dados.datas, // Datas no eixo X
                    datasets: [{
                        label: '<?php echo $titulo; ?>',
                        data: dados.valores, // Valores no eixo Y
                        borderColor: '<?php echo $corGrafico; ?>', // Cor da linha
                        backgroundColor: '<?php echo $corFundo; ?>', // Cor do preenchimento
                        borderWidth: 3,       // Espessura da linha
                        fill: true,           // Preenche a área abaixo da linha
                        tension: 0.3,         // Suavização da curva (0 = reta, 1 = curva)
                        pointRadius: 4        // Tamanho dos pontos
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { 
                        legend: { display: false } // Esconde a legenda
                    },
                    scales: { 
                        y: { 
                            beginAtZero: true // Começa do zero
                        }, 
                        x: { 
                            grid: { display: false },
                            ticks: { 
                                maxTicksLimit: 8, // Máximo de 8 rótulos visíveis
                                maxRotation: 30,  // Rotação máxima dos rótulos
                                minRotation: 0,   // Rotação mínima
                                autoSkip: true,   // Pula rótulos se houver muitos
                                font: { size: 10 } // Tamanho da fonte
                            }
                        } 
                    }
                }
            });
            <?php endif; ?>
        });
    </script>
    <?php endif; ?>
</body>
</html>