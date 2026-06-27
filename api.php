<?php
/**
 * API para recolha e envio de informações
 * Este ficheiro é o ponto central de comunicação entre o frontend (dashboard, webcam, etc.)
 * e os dados armazenados em ficheiros de texto. Funciona como uma API REST.
 */

// =============================================
// CABEÇALHOS HTTP - LINHA POR LINHA
// =============================================

// Define que o conteúdo da resposta será em formato JSON
// Isto diz ao navegador: "O que vou enviar é JSON, não HTML"
header('Content-Type: application/json');

// Permite que qualquer domínio (origem) possa aceder a esta API
// O asterisco (*) significa "todos" - útil para desenvolvimento
// Em produção, isto deve ser restringido por segurança
header('Access-Control-Allow-Origin: *');

// Permite apenas os métodos HTTP GET e POST
// Outros métodos como PUT, DELETE, PATCH são bloqueados
header('Access-Control-Allow-Methods: GET, POST');

// =============================================
// INCLUSÃO DE DEPENDÊNCIAS
// =============================================

// Inclui o ficheiro 'funcoes.php' que contém todas as funções auxiliares
// O 'require_once' garante que o ficheiro é incluído uma única vez
// Se o ficheiro não existir, o PHP para a execução com erro fatal
require_once 'includes/funcoes.php';

// =============================================
// CONFIGURAÇÃO DOS SENSORES - ARRAY ASSOCIATIVO
// =============================================

// $SENSORES é um array associativo (também chamado de dicionário ou mapa)
// Cada chave é o nome do sensor, cada valor é outro array com configurações
$SENSORES = [
    // Sensor de TEMPERATURA
    'temperatura'  => [  // Chave: 'temperatura'
        'ficheiro' => 'dados/temperatura.txt',  // Onde os dados são guardados
        'unidade'  => '°C',                     // Unidade de medida (graus Celsius)
        'min'      => -50,                      // Valor mínimo aceitável (-50°C)
        'max'      => 100                       // Valor máximo aceitável (100°C)
    ],
    // Sensor de HUMIDADE
    'humidade'     => [  // Chave: 'humidade'
        'ficheiro' => 'dados/humidade.txt',     // Onde os dados são guardados
        'unidade'  => '%',                      // Unidade de medida (percentagem)
        'min'      => 0,                       // Valor mínimo aceitável (0%)
        'max'      => 100                      // Valor máximo aceitável (100%)
    ],
    // Sensor de LUMINOSIDADE
    'luminosidade' => [  // Chave: 'luminosidade'
        'ficheiro' => 'dados/luminosidade.txt', // Onde os dados são guardados
        'unidade'  => '',                       // Sem unidade (dados categóricos)
        'min'      => null,                    // null = sem limite mínimo
        'max'      => null                     // null = sem limite máximo
    ],
];

// =============================================
// MAPEAMENTO DE NOMES (Arduino → Sistema)
// =============================================

// Este array permite que o Arduino envie nomes alternativos para os sensores
// Por exemplo, se o Arduino enviar "temperatura", o sistema mapeia para "temperatura"
// A chave é o nome que o Arduino envia, o valor é o nome interno do sistema
$MAPA_NOMES_ARDUINO = [
    'temperatura'  => 'temperatura',  // Mapeia 'temperatura' para 'temperatura'
    'humidade'     => 'humidade',     // Mapeia 'humidade' para 'humidade'
    'luminosidade' => 'luminosidade', // Mapeia 'luminosidade' para 'luminosidade'
];

// =============================================
// CONFIGURAÇÃO DOS ATUADORES
// =============================================

// $ATUADORES é um array simples (lista) com os nomes dos atuadores disponíveis
// Atuador = dispositivo que executa uma ação (luz, ventilador, etc.)
$ATUADORES = ['luz', 'ventilador'];

// Caminho do ficheiro onde são guardados os estados dos atuadores
// Este ficheiro guarda registos como: "luz|VERDE|2026-06-26 10:30:00"
$FICHEIRO_ATUADORES = 'dados/atuadores.txt';

// ⬇️⬇️⬇️ ALTERAÇÃO AQUI ⬇️⬇️⬇️
// Array que define os estados possíveis para cada atuador
// Chave = nome do atuador, valor = array com estados permitidos
$ESTADOS_POR_ATUADOR = [
    'luz'        => ['VERDE', 'VERMELHO'],  // A LUZ só pode estar VERDE ou VERMELHO
    'ventilador' => ['ON', 'OFF'],          // O VENTILADOR só pode estar ON ou OFF
];
// ⬆️⬆️⬆️ ALTERAÇÃO AQUI ⬆️⬆️⬆️

// =============================================
// FUNÇÃO: sensorValido()
// =============================================
// Verifica se um determinado sensor existe na configuração
// Parâmetros:
//   - $sensor: nome do sensor a verificar (string)
//   - $sensoresDisponiveis: array com todos os sensores configurados
// Retorno: true se o sensor existir, false caso contrário
function sensorValido($sensor, $sensoresDisponiveis) {
    // array_key_exists() verifica se a chave existe no array
    // Retorna true se a chave '$sensor' existir em '$sensoresDisponiveis'
    return array_key_exists($sensor, $sensoresDisponiveis);
}

// =============================================
// FUNÇÃO: valorValido()
// =============================================
// Valida um valor de sensor de acordo com as regras definidas
// Parâmetros:
//   - $valor: o valor a validar (string)
//   - $configSensor: configuração do sensor (com min, max, etc.)
//   - &$erro: referência para guardar mensagem de erro (passado por referência)
//             O & significa que a variável é passada por referência,
//             ou seja, qualquer alteração dentro da função afeta a variável original
// Retorno: true se válido, false se inválido
function valorValido($valor, $configSensor, &$erro) {
    // Remove espaços em branco no início e fim da string
    // Ex: "  23.5  " → "23.5"
    $valor = trim($valor);
    
    // ===== VALIDAÇÃO 1: Verifica se o valor está vazio =====
    // Se for uma string vazia "" → erro
    if ($valor === '') { 
        $erro = 'O valor não pode estar vazio';  // Guarda a mensagem de erro
        return false;                             // Sai da função com false (inválido)
    }
    
    // ===== VALIDAÇÃO 2: Verifica se contém caracteres proibidos =====
    // O pipe '|' é usado como separador nos ficheiros, não pode estar no valor
    // Também verifica quebras de linha \r ou \n (poderiam quebrar o ficheiro)
    if (strpos($valor, '|') !== false || preg_match('/[\r\n]/', $valor)) { 
        $erro = 'Valor contém caracteres não permitidos'; 
        return false; 
    }
    
    // ===== VALIDAÇÃO 3: Verifica se o sensor aceita texto =====
    // Se o sensor não tem limite mínimo (min === null), é porque aceita texto
    // Ex: luminosidade aceita "FRACA", "NORMAL", "FORTE" - não é numérico
    if ($configSensor['min'] === null) return true;  // Válido! (aceita texto)
    
    // ===== VALIDAÇÃO 4: Normaliza o número (vírgula → ponto) =====
    // Substitui vírgula por ponto para números decimais no formato português
    // Ex: "23,5" → "23.5" (para o PHP entender como número)
    $valorNormalizado = str_replace(',', '.', $valor);
    
    // ===== VALIDAÇÃO 5: Verifica se o valor é numérico =====
    // is_numeric() retorna true se a string pode ser interpretada como número
    // Ex: "23.5" → true, "abc" → false
    if (!is_numeric($valorNormalizado)) { 
        $erro = 'O valor tem de ser numérico'; 
        return false; 
    }
    
    // ===== VALIDAÇÃO 6: Converte para número =====
    // (float) faz a conversão explícita para número decimal (ponto flutuante)
    // Ex: "23.5" → 23.5 (número)
    $numero = (float) $valorNormalizado;
    
    // ===== VALIDAÇÃO 7: Verifica se está dentro do intervalo =====
    // Se o número for menor que o mínimo OU maior que o máximo → erro
    if ($numero < $configSensor['min'] || $numero > $configSensor['max']) { 
        $erro = "Valor fora do intervalo esperado ({$configSensor['min']} a {$configSensor['max']})"; 
        return false; 
    }
    
    // ===== TUDO VÁLIDO! =====
    // Se passou por todas as validações, o valor é válido
    return true; 
}

// =============================================
// OBTÉM A AÇÃO SOLICITADA
// =============================================

// $_GET é um array superglobal que contém os parâmetros da URL
// Ex: api.php?acao=ler&sensor=temperatura → $_GET['acao'] = 'ler'
// O operador ?? (null coalescing) significa: "se não existir, usa '' (string vazia)"
// trim() remove espaços em branco no início e fim
$acao = trim($_GET['acao'] ?? '');

// =============================================
// SWITCH PRINCIPAL - ROTEAMENTO DE AÇÕES
// =============================================
// O switch é como um "selecionador" - executa código diferente conforme o valor da variável
// Cada 'case' corresponde a uma ação diferente que a API pode executar
// O 'break' é obrigatório para sair do switch e não executar os cases seguintes
switch ($acao) {

    // ==========================================
    // CASO 'ler' - LER VALOR ATUAL DE UM SENSOR
    // ==========================================
    // Este case é executado quando a ação é "ler"
    // Ex: api.php?acao=ler&sensor=temperatura
    case 'ler':
        // Obtém o nome do sensor a ler (vem da URL: ?sensor=temperatura)
        // $_GET['sensor'] pega o valor do parâmetro 'sensor' da URL
        $sensor = trim($_GET['sensor'] ?? '');
        
        // ===== VERIFICA SE O SENSOR É 'todos' =====
        // Se o sensor for 'todos', devolve todos os sensores de uma vez
        if ($sensor === 'todos') {
            // Cria um array com todos os dados dos sensores
            $dados = [
                // Chama a função lerValorAtual() para cada sensor
                // Passa o caminho do ficheiro de cada sensor
                'temperatura'  => lerValorAtual($SENSORES['temperatura']['ficheiro']),
                'humidade'     => lerValorAtual($SENSORES['humidade']['ficheiro']),
                'luminosidade' => lerValorAtual($SENSORES['luminosidade']['ficheiro']),
                // date() formata a data/hora atual no formato ISO (ano-mês-dia hora:minuto:segundo)
                'timestamp'    => date('Y-m-d H:i:s') // data/hora atual
            ];
            // echo json_encode() converte o array PHP para JSON e envia como resposta
            // json_encode() transforma arrays PHP em strings JSON
            echo json_encode(['sucesso' => true, 'dados' => $dados]);
            break; // Sai do switch (não executa mais nada neste case)
        }
        
        // ===== VERIFICA SE O SENSOR É VÁLIDO =====
        // Chama a função sensorValido() para verificar se o sensor existe
        if (sensorValido($sensor, $SENSORES)) {
            // Pega a configuração do sensor (array com ficheiro, unidade, min, max)
            $config = $SENSORES[$sensor];
            // Lê o valor atual do sensor chamando lerValorAtual()
            $valor  = lerValorAtual($config['ficheiro']);
            // Devolve o valor com a unidade de medida em formato JSON
            echo json_encode([
                'sucesso' => true,            // Indica que a operação foi bem-sucedida
                'sensor' => $sensor,          // Nome do sensor
                'valor' => $valor,            // Valor lido
                'unidade' => $config['unidade'] // Unidade de medida
            ]);
        } else {
            // Sensor inválido: devolve erro em JSON
            echo json_encode([
                'sucesso' => false, 
                'erro' => 'Sensor inválido. Use: temperatura, humidade, luminosidade ou todos'
            ]);
        }
        break; // Sai do switch

    // ==========================================
    // CASO 'registar' - REGISTAR UM NOVO VALOR
    // ==========================================
    // Este case é executado quando a ação é "registar"
    // Ex: POST api.php?acao=registar (com dados no corpo da requisição)
    case 'registar':
        // ===== VERIFICA O MÉTODO HTTP =====
        // $_SERVER['REQUEST_METHOD'] contém o método HTTP usado (GET, POST, etc.)
        // Verifica se o método é POST (por segurança, só aceitamos POST para registar)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Se não for POST, devolve erro
            echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido. Use POST para registar']);
            break; // Sai do switch
        }
        
        // ===== OBTÉM OS DADOS DO POST =====
        // $_POST é um array superglobal com os dados enviados no corpo da requisição POST
        // Tenta obter 'sensor' ou 'nome' (prioridade para 'sensor')
        // Se nenhum existir, usa '' (string vazia)
        $sensor = trim($_POST['sensor'] ?? $_POST['nome'] ?? '');
        // Obtém o valor do campo 'valor' do POST
        $valor  = $_POST['valor'] ?? '';
        
        // ===== MAPEIA O NOME DO SENSOR =====
        // Verifica se existe mapeamento para este nome
        // Se o Arduino enviar um nome alternativo, converte para o nome interno
        if (isset($MAPA_NOMES_ARDUINO[$sensor])) {
            $sensor = $MAPA_NOMES_ARDUINO[$sensor];
        }
        
        // ===== VERIFICA SE O SENSOR FOI ENVIADO =====
        if ($sensor === '') {
            echo json_encode(['sucesso' => false, 'erro' => 'Dados incompletos. Envie: sensor (ou nome) e valor']);
            break; // Sai do switch
        }
        
        // ===== VERIFICA SE O SENSOR É VÁLIDO =====
        if (!sensorValido($sensor, $SENSORES)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Sensor inválido. Use: temperatura, humidade ou luminosidade']);
            break; // Sai do switch
        }
        
        // ===== VALIDA O VALOR =====
        // Pega a configuração do sensor
        $config = $SENSORES[$sensor];
        $erroValidacao = ''; // Variável para guardar mensagem de erro
        // Chama a função valorValido() que valida o valor
        if (!valorValido($valor, $config, $erroValidacao)) {
            // Se o valor for inválido, devolve o erro
            echo json_encode(['sucesso' => false, 'erro' => $erroValidacao]);
            break; // Sai do switch
        }
        
        // ===== NORMALIZA E REGISTA =====
        // Remove espaços e substitui vírgula por ponto (formato português)
        $valor = trim(str_replace(',', '.', $valor));
        // Chama a função registarSensor() para guardar no ficheiro
        registarSensor($config['ficheiro'], $valor);
        
        // ===== DEVOLVE CONFIRMAÇÃO =====
        // ucfirst() capitaliza a primeira letra da string (ex: "temperatura" → "Temperatura")
        echo json_encode([
            'sucesso'   => true,
            'mensagem'  => ucfirst($sensor) . ' registada', // "Temperatura registada"
            'sensor'    => $sensor,
            'valor'     => $valor,
            'timestamp' => date('Y-m-d H:i:s') // Data/hora atual
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'dados_raspberry' - RECEBER DADOS DA RASPBERRY
    // ==========================================
    // Este case é específico para receber dados da Raspberry Pi
    // Ex: api.php?acao=dados_raspberry&luz=0&estado=VERMELHO
    case 'dados_raspberry':
        // ===== OBTÉM OS PARÂMETROS =====
        // Obtém o nível de luz (0 = muita luz, 1 = pouca luz)
        // $_GET['luz'] pega o parâmetro 'luz' da URL
        $nivelLuz = $_GET['luz'] ?? null;
        // Obtém o estado (VERDE ou VERMELHO) e converte para maiúsculas
        // strtoupper() converte a string para maiúsculas (ex: "vermelho" → "VERMELHO")
        $estado   = strtoupper(trim($_GET['estado'] ?? ''));
        
        // ===== VALIDA O PARÂMETRO 'luz' =====
        // Verifica se o parâmetro 'luz' foi enviado e se é '0' ou '1'
        // in_array() verifica se o valor existe no array
        // O terceiro parâmetro true significa comparação estrita (===)
        if ($nivelLuz === null || !in_array($nivelLuz, ['0', '1'], true)) {
            echo json_encode([
                'sucesso' => false, 
                'erro' => 'Parâmetro "luz" inválido. Use 0 (muita luz) ou 1 (pouca luz)'
            ]);
            break; // Sai do switch
        }
        
        // ===== VALIDA O ESTADO =====
        // Pega as cores válidas para a luz
        $coresValidas = $ESTADOS_POR_ATUADOR['luz']; // ['VERDE', 'VERMELHO']
        // Verifica se o estado está entre as cores válidas
        if (!in_array($estado, $coresValidas, true)) {
            // implode() une os elementos do array com um separador (ex: "VERDE, VERMELHO")
            $opcoesCores = implode(', ', $coresValidas);
            echo json_encode([
                'sucesso' => false, 
                'erro' => "Parâmetro \"estado\" inválido. Use: $opcoesCores"
            ]);
            break; // Sai do switch
        }
        
        // ===== OBTÉM A HORA (OPCIONAL) =====
        // Obtém a hora do parâmetro 'hora' (opcional)
        $hora = trim($_GET['hora'] ?? '');
        // strtotime() tenta converter a string para timestamp (data/hora)
        // Se a hora estiver vazia ou for inválida, usa a hora atual
        if (empty($hora) || !strtotime($hora)) {
            $hora = date('Y-m-d H:i:s'); // Hora atual
        }

        // ⬇️⬇️⬇️ ALTERAÇÃO AQUI (Invertido para a tua lógica) ⬇️⬇️⬇️
        // ===== CONVERTE NÍVEL DE LUZ PARA CATEGORIA =====
        // Converte o valor binário do sensor em categoria de texto
        // 0 (muita luz) = FRACA (porque queres VERMELHO = Forte, logo 0 é Fraco)
        // 1 (pouca luz) = FORTE (porque queres VERDE = Fraco, logo 1 é Forte)
        // Operador ternário: condição ? valor_se_verdadeiro : valor_se_falso
        $categoriaLuz = ($nivelLuz === '0') ? 'FRACA' : 'FORTE';

        // ==========================================
        // GUARDA A LUMINOSIDADE NO FICHEIRO
        // ==========================================
        // dirname() obtém o diretório do caminho do ficheiro
        // Ex: dirname('dados/luminosidade.txt') → 'dados'
        $pasta = dirname($SENSORES['luminosidade']['ficheiro']);
        // is_dir() verifica se a pasta existe
        // Se não existir, mkdir() cria a pasta
        // 0777 = permissões (leitura/escrita/execução para todos)
        // true = cria pastas recursivamente (se necessário)
        if (!is_dir($pasta)) mkdir($pasta, 0777, true);
        // file_put_contents() escreve dados num ficheiro
        // FILE_APPEND = adiciona ao fim do ficheiro (não substitui)
        // LOCK_EX = bloqueia o ficheiro para escrita (evita conflitos)
        // PHP_EOL é a quebra de linha correta para o sistema operativo
        file_put_contents(
            $SENSORES['luminosidade']['ficheiro'],  // Caminho do ficheiro
            $hora . '|' . $categoriaLuz . PHP_EOL,  // Conteúdo: data|valor\n
            FILE_APPEND | LOCK_EX                    // Flags: adicionar e bloquear
        );

        // ==========================================
        // GUARDA O ESTADO DO ATUADOR LUZ
        // ==========================================
        // Obtém o diretório do ficheiro de atuadores
        $pasta2 = dirname($FICHEIRO_ATUADORES);
        // Cria a pasta se não existir
        if (!is_dir($pasta2)) mkdir($pasta2, 0777, true);
        // Escreve no ficheiro de atuadores
        // Formato: atuador|estado|data
        file_put_contents(
            $FICHEIRO_ATUADORES,          // Caminho do ficheiro
            'luz|' . $estado . '|' . $hora . PHP_EOL, // Conteúdo
            FILE_APPEND | LOCK_EX          // Flags: adicionar e bloquear
        );
        
        // ===== DEVOLVE CONFIRMAÇÃO =====
        echo json_encode([
            'sucesso'          => true,
            'mensagem'         => 'Luminosidade e estado da luz registados',
            'nivel_digital'    => (int) $nivelLuz, // Converte para inteiro (0 ou 1)
            'categoria_luz'    => $categoriaLuz,   // FRACA ou FORTE
            'estado_semaforo'  => $estado,         // VERDE ou VERMELHO
            'atuador_luz'      => $estado,         // VERDE ou VERMELHO
            'timestamp'        => date('Y-m-d H:i:s') // Hora atual
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'historico' - LER HISTÓRICO DE UM SENSOR
    // ==========================================
    // Ex: api.php?acao=historico&sensor=temperatura&limite=50
    case 'historico':
        // Obtém o nome do sensor
        $sensor = trim($_GET['sensor'] ?? '');
        // Obtém o limite (número de registos) - padrão 50, máximo 500
        $limite = $_GET['limite'] ?? 50;
        // Verifica se o limite é numérico e positivo
        if (!is_numeric($limite) || (int) $limite <= 0) $limite = 50;
        // min() garante que o limite não ultrapassa 500
        else $limite = min((int) $limite, 500);
        
        // Se o sensor for 'todos'
        if ($sensor === 'todos') {
            // Devolve histórico de todos os sensores
            $dados = [
                'temperatura'  => lerHistorico($SENSORES['temperatura']['ficheiro'], $limite),
                'humidade'     => lerHistorico($SENSORES['humidade']['ficheiro'], $limite),
                'luminosidade' => lerHistorico($SENSORES['luminosidade']['ficheiro'], $limite),
                'timestamp'    => date('Y-m-d H:i:s')
            ];
            echo json_encode(['sucesso' => true, 'dados' => $dados]);
            break; // Sai do switch
        }
        
        // Se o sensor for válido
        if (sensorValido($sensor, $SENSORES)) {
            // Lê o histórico do sensor
            $dados = lerHistorico($SENSORES[$sensor]['ficheiro'], $limite);
            // count() conta o número de elementos no array
            echo json_encode([
                'sucesso' => true, 
                'sensor' => $sensor, 
                'total' => count($dados), 
                'dados' => $dados
            ]);
        } else {
            // Sensor inválido
            echo json_encode([
                'sucesso' => false, 
                'erro' => 'Sensor inválido. Use: temperatura, humidade, luminosidade ou todos'
            ]);
        }
        break; // Sai do switch

    // ==========================================
    // CASO 'limpar' - APAGAR DADOS DE UM SENSOR
    // ==========================================
    // Ex: api.php?acao=limpar&sensor=todos&senha=password
    case 'limpar':
        // ===== VERIFICA SENHA DE ADMIN =====
        // Obtém a senha do parâmetro 'senha'
        $senha = $_GET['senha'] ?? '';
        // validarSenhaAdmin() verifica se a senha está correta
        if (!validarSenhaAdmin($senha)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Senha incorreta']);
            break; // Sai do switch
        }
        
        // ===== OBTÉM O SENSOR A LIMPAR =====
        $sensor = trim($_GET['sensor'] ?? '');
        
        // Se for 'todos', limpa todos os sensores
        if ($sensor === 'todos') {
            // foreach percorre cada sensor na configuração
            foreach ($SENSORES as $config) {
                // file_exists() verifica se o ficheiro existe
                if (file_exists($config['ficheiro'])) {
                    // file_put_contents() com '' (string vazia) esvazia o ficheiro
                    file_put_contents($config['ficheiro'], '');
                }
            }
            echo json_encode(['sucesso' => true, 'mensagem' => 'Todos os dados foram limpos']);
        } 
        // Se for um sensor específico e válido
        elseif (sensorValido($sensor, $SENSORES)) {
            $ficheiro = $SENSORES[$sensor]['ficheiro'];
            if (file_exists($ficheiro)) {
                file_put_contents($ficheiro, ''); // Esvazia o ficheiro
                echo json_encode(['sucesso' => true, 'mensagem' => ucfirst($sensor) . ' limpo(s)']);
            } else {
                echo json_encode(['sucesso' => false, 'erro' => 'Ficheiro não encontrado']);
            }
        } else {
            echo json_encode([
                'sucesso' => false, 
                'erro' => 'Sensor inválido. Use: temperatura, humidade, luminosidade ou todos'
            ]);
        }
        break; // Sai do switch

    // ==========================================
    // CASO 'ler_atuador' - LER ESTADO DE UM ATUADOR
    // ==========================================
    // Ex: api.php?acao=ler_atuador&atuador=luz
    case 'ler_atuador':
        // Obtém o nome do atuador
        $atuador = trim($_GET['atuador'] ?? '');
        // in_array() verifica se o atuador existe na lista de atuadores
        if (!in_array($atuador, $ATUADORES, true)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Atuador inválido. Use: luz ou ventilador']);
            break; // Sai do switch
        }
        // Lê o estado atual do atuador no ficheiro
        // Se não houver estado, usa 'AUTO'
        $estado = lerEstadoAtuador($FICHEIRO_ATUADORES, $atuador) ?? 'AUTO';
        echo json_encode(['sucesso' => true, 'atuador' => $atuador, 'estado' => $estado]);
        break; // Sai do switch

    // ==========================================
    // CASO 'registar_atuador' - REGISTAR ESTADO DE ATUADOR
    // ==========================================
    // Ex: POST api.php?acao=registar_atuador (com atuador=luz&estado=VERDE)
    case 'registar_atuador':
        // ===== VERIFICA O MÉTODO HTTP =====
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode([
                'sucesso' => false, 
                'erro' => 'Método não permitido. Use POST para registar_atuador'
            ]);
            break; // Sai do switch
        }
        
        // ===== OBTÉM OS DADOS =====
        $atuador = trim($_POST['atuador'] ?? '');
        // strtoupper() converte para maiúsculas
        $estado  = trim(strtoupper($_POST['estado'] ?? ''));
        
        // ===== VALIDA O ATUADOR =====
        if (!in_array($atuador, $ATUADORES, true)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Atuador inválido. Use: luz ou ventilador']);
            break; // Sai do switch
        }
        
        // ===== VALIDA O ESTADO =====
        // Pega os estados aceites para este atuador
        $estadosAceites = $ESTADOS_POR_ATUADOR[$atuador];
        // Verifica se o estado está entre os aceites
        if (!in_array($estado, $estadosAceites, true)) {
            // implode() une os estados com ', '
            $opcoes = implode(', ', $estadosAceites);
            echo json_encode([
                'sucesso' => false, 
                'erro' => "Estado inválido para '$atuador'. Use: $opcoes"
            ]);
            break; // Sai do switch
        }
        
        // ===== REGISTA O ESTADO =====
        registarAtuador($FICHEIRO_ATUADORES, $atuador, $estado);
        echo json_encode([
            'sucesso'   => true,
            'mensagem'  => ucfirst($atuador) . ' atualizado(a)',
            'atuador'   => $atuador,
            'estado'    => $estado,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'historico_atuador' - HISTÓRICO DE ATUADOR
    // ==========================================
    // Ex: api.php?acao=historico_atuador&atuador=luz&limite=50
    case 'historico_atuador':
        // Obtém o atuador
        $atuador = trim($_GET['atuador'] ?? '');
        if (!in_array($atuador, $ATUADORES, true)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Atuador inválido. Use: luz ou ventilador']);
            break; // Sai do switch
        }
        // Obtém o limite (padrão 50, máximo 500)
        $limite = $_GET['limite'] ?? 50;
        if (!is_numeric($limite) || (int) $limite <= 0) $limite = 50;
        else $limite = min((int) $limite, 500);
        
        // Lê o histórico do atuador
        $dados = lerHistoricoAtuador($FICHEIRO_ATUADORES, $atuador, $limite);
        echo json_encode([
            'sucesso' => true, 
            'atuador' => $atuador, 
            'total' => count($dados), 
            'dados' => $dados
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'webcam_upload' - RECEBER IMAGEM DA WEBCAM
    // ==========================================
    // Ex: POST api.php?acao=webcam_upload (com image=base64)
    case 'webcam_upload':
        // ===== VERIFICA O MÉTODO HTTP =====
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'error' => 'Método não permitido. Use POST']);
            break; // Sai do switch
        }
        
        // ===== OBTÉM A IMAGEM =====
        // Recebe a imagem em base64 (enviada pelo JavaScript)
        $imageData = $_POST['image'] ?? '';
        $timestamp = $_POST['timestamp'] ?? date('Y-m-d H:i:s');
        
        // Verifica se a imagem foi enviada
        if (empty($imageData)) {
            echo json_encode(['success' => false, 'error' => 'Nenhuma imagem recebida']);
            break; // Sai do switch
        }
        
        // ===== DECODIFICA A IMAGEM =====
        // base64_decode() converte a string base64 para dados binários
        // Ex: "data:image/jpeg;base64,/9j/4AAQ..." → bytes da imagem
        $imageBytes = base64_decode($imageData);
        // Se falhar, $imageBytes será false
        if ($imageBytes === false) {
            echo json_encode(['success' => false, 'error' => 'Erro ao decodificar imagem']);
            break; // Sai do switch
        }
        
        // ===== GUARDA A IMAGEM =====
        // Gera nome de ficheiro único com data/hora
        // date('Ymd_His') → Ex: 20260626_103045 (ano-mês-dia_hora-minuto-segundo)
        $filename = 'webcam_' . date('Ymd_His') . '.jpg';
        $filepath = 'dados/webcam/' . $filename;
        
        // Cria a pasta se não existir
        if (!is_dir('dados/webcam')) mkdir('dados/webcam', 0777, true);
        
        // file_put_contents() guarda os bytes da imagem no ficheiro
        file_put_contents($filepath, $imageBytes);
        
        // ===== GUARDA A ÚLTIMA CAPTURA =====
        // Guarda a última captura (imagem base64 + timestamp + nome do ficheiro)
        // Isto permite mostrar a última imagem capturada sem ler o ficheiro completo
        $lastCaptureData = $imageData . '|' . $timestamp . '|' . $filename;
        file_put_contents('dados/webcam/last_capture.txt', $lastCaptureData);
        
        // ===== DEVOLVE CONFIRMAÇÃO =====
        echo json_encode([
            'success' => true,
            'message' => 'Imagem salva com sucesso',
            'filename' => $filename,
            'timestamp' => $timestamp
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'webcam_last' - ÚLTIMA CAPTURA DA WEBCAM
    // ==========================================
    // Ex: api.php?acao=webcam_last
    case 'webcam_last':
        // Caminho do ficheiro com a última captura
        $lastFile = 'dados/webcam/last_capture.txt';
        // file_exists() verifica se o ficheiro existe
        if (!file_exists($lastFile)) {
            echo json_encode(['success' => false, 'error' => 'Nenhuma captura disponível']);
            break; // Sai do switch
        }
        
        // file_get_contents() lê todo o conteúdo do ficheiro
        $content = file_get_contents($lastFile);
        // explode() separa a string pelo separador '|'
        // Ex: "imagem|timestamp|filename" → ['imagem', 'timestamp', 'filename']
        $parts = explode('|', $content);
        
        // Verifica se temos exatamente 3 partes
        if (count($parts) === 3) {
            echo json_encode([
                'success' => true,
                'image' => $parts[0],      // Dados base64 da imagem
                'timestamp' => $parts[1],  // Data/hora da captura
                'filename' => $parts[2]    // Nome do ficheiro
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Dados inválidos']);
        }
        break; // Sai do switch

    // ==========================================
    // CASO 'contar_fotos' - CONTAR FOTOS GUARDADAS
    // ==========================================
    // Ex: api.php?acao=contar_fotos
    case 'contar_fotos':
        // Caminho da pasta com as fotos
        $pasta = 'dados/webcam/';
        $total = 0; // Inicializa o contador com zero
        
        // is_dir() verifica se a pasta existe
        if (is_dir($pasta)) {
            // scandir() lista todos os ficheiros e pastas dentro da pasta
            // Ex: ['.', '..', 'webcam_20260626_103045.jpg', 'webcam_20260626_103145.jpg', ...]
            $arquivos = scandir($pasta);
            // foreach percorre cada item da lista
            foreach ($arquivos as $arquivo) {
                // pathinfo() retorna informações sobre o caminho do ficheiro
                // PATHINFO_EXTENSION = extensão do ficheiro (ex: 'jpg')
                if (pathinfo($arquivo, PATHINFO_EXTENSION) === 'jpg') {
                    $total++; // Incrementa o contador em 1
                }
            }
        }
        echo json_encode(['sucesso' => true, 'total' => $total]);
        break; // Sai do switch

    // ==========================================
    // CASO 'comando_mcu' - ENVIAR COMANDO PARA MCU
    // ==========================================
    // Ex: POST api.php?acao=comando_mcu (com comando=led&valor=ON)
    case 'comando_mcu':
        // ===== VERIFICA O MÉTODO HTTP =====
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido. Use POST']);
            break; // Sai do switch
        }
        
        // ===== OBTÉM OS DADOS =====
        $comando = trim($_POST['comando'] ?? '');
        $valor = trim($_POST['valor'] ?? '');
        
        // Verifica se o comando foi enviado
        if (empty($comando)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Comando não pode estar vazio']);
            break; // Sai do switch
        }
        
        // ===== GUARDA O COMANDO =====
        // Cria a pasta de comandos se não existir
        if (!is_dir('dados/comandos')) mkdir('dados/comandos', 0777, true);
        
        // Cria um array com os dados do comando
        $dados = [
            'comando' => $comando, 
            'valor' => $valor, 
            'timestamp' => date('Y-m-d H:i:s')
        ];
        // json_encode() converte o array para JSON
        // file_put_contents() guarda no ficheiro (substitui o conteúdo anterior)
        file_put_contents('dados/comandos/mcu.txt', json_encode($dados));
        
        echo json_encode([
            'sucesso' => true, 
            'mensagem' => "Comando '$comando' enviado para o MCU", 
            'dados' => $dados
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'comando_sbc' - ENVIAR COMANDO PARA SBC
    // ==========================================
    // Ex: POST api.php?acao=comando_sbc (com comando=foto)
    case 'comando_sbc':
        // ===== VERIFICA O MÉTODO HTTP =====
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['sucesso' => false, 'erro' => 'Método não permitido. Use POST']);
            break; // Sai do switch
        }
        
        // ===== OBTÉM OS DADOS =====
        $comando = trim($_POST['comando'] ?? '');
        $valor = trim($_POST['valor'] ?? '');
        
        if (empty($comando)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Comando não pode estar vazio']);
            break; // Sai do switch
        }
        
        // ===== GUARDA O COMANDO =====
        if (!is_dir('dados/comandos')) mkdir('dados/comandos', 0777, true);
        
        $dados = [
            'comando' => $comando, 
            'valor' => $valor, 
            'timestamp' => date('Y-m-d H:i:s')
        ];
        file_put_contents('dados/comandos/sbc.txt', json_encode($dados));
        
        echo json_encode([
            'sucesso' => true, 
            'mensagem' => "Comando '$comando' enviado para o SBC", 
            'dados' => $dados
        ]);
        break; // Sai do switch

    // ==========================================
    // CASO 'ler_comandos' - LER COMANDOS PENDENTES
    // ==========================================
    // Ex: api.php?acao=ler_comandos&tipo=mcu
    case 'ler_comandos':
        // Obtém o tipo (mcu ou sbc)
        $tipo = $_GET['tipo'] ?? 'mcu';
        // Verifica se o tipo é válido
        if (!in_array($tipo, ['mcu', 'sbc'], true)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Tipo inválido. Use: mcu ou sbc']);
            break; // Sai do switch
        }
        
        // Constrói o caminho do ficheiro
        $ficheiro = "dados/comandos/{$tipo}.txt";
        // Verifica se o ficheiro existe
        if (!file_exists($ficheiro)) {
            echo json_encode(['sucesso' => false, 'erro' => 'Nenhum comando disponível']);
            break; // Sai do switch
        }
        
        // Lê o conteúdo do ficheiro
        $conteudo = file_get_contents($ficheiro);
        // json_decode() converte JSON para array PHP
        // O segundo parâmetro true = converte para array associativo (em vez de objeto)
        $dados = json_decode($conteudo, true);
        // Se falhar (JSON inválido), $dados será null
        if ($dados === null) {
            echo json_encode(['sucesso' => false, 'erro' => 'Erro ao ler comando']);
            break; // Sai do switch
        }
        
        echo json_encode(['sucesso' => true, 'tipo' => $tipo, 'comando' => $dados]);
        break; // Sai do switch

    // ==========================================
    // DEFAULT - AÇÃO INVÁLIDA OU EM FALTA
    // ==========================================
    // Este é o caso "default" - executado quando nenhum case corresponde
    default:
        // Devolve uma lista de ações disponíveis para ajudar o utilizador
        echo json_encode([
            'sucesso' => false, // Indica que a operação falhou
            'erro'    => 'Ação inválida ou em falta', // Mensagem de erro
            'acoes_disponiveis' => [ // Lista de ações possíveis (documentação)
                'ler' => 'GET api.php?acao=ler&sensor=temperatura',
                'registar' => 'POST api.php?acao=registar → sensor=temperatura&valor=23.5',
                'dados_raspberry' => 'GET api.php?acao=dados_raspberry&luz=0&estado=VERMELHO',
                'historico' => 'GET api.php?acao=historico&sensor=temperatura',
                'limpar' => 'GET api.php?acao=limpar&sensor=todos&senha=...',
                'ler_atuador' => 'GET api.php?acao=ler_atuador&atuador=luz',
                'registar_atuador' => 'POST api.php?acao=registar_atuador → atuador=luz&estado=ON',
                'historico_atuador' => 'GET api.php?acao=historico_atuador&atuador=luz',
                'webcam_upload' => 'POST api.php?acao=webcam_upload → image=base64',
                'webcam_last' => 'GET api.php?acao=webcam_last',
                'contar_fotos' => 'GET api.php?acao=contar_fotos',
                'comando_mcu' => 'POST api.php?acao=comando_mcu → comando=led&valor=ON',
                'comando_sbc' => 'POST api.php?acao=comando_sbc → comando=foto',
                'ler_comandos' => 'GET api.php?acao=ler_comandos&tipo=mcu'
            ]
        ]);
}
// FIM DO SWITCH

// FIM DO FICHEIRO
// Não há ?> no final para evitar problemas com espaços em branco
?>