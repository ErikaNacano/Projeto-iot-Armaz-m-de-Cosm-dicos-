<?php
// =============================================
// FUNÇÕES AUXILIARES DO SISTEMA
// =============================================
// Este ficheiro contém todas as funções reutilizáveis do sistema
// É incluído em todas as páginas que precisam destas funções

// =============================================
// GESTÃO DE SESSÃO
// =============================================

// session_status() retorna o estado atual da sessão
// PHP_SESSION_NONE = a sessão não foi iniciada
// Se a sessão NÃO estiver iniciada, inicia-a
if (session_status() === PHP_SESSION_NONE) {
    session_start(); // Inicia a sessão (ou continua a existente)
}

// =============================================
// FUNÇÃO: registarSensor()
// =============================================
// Regista um novo valor de sensor num ficheiro de texto
// Parâmetros:
//   - $ficheiro: caminho do ficheiro onde guardar (string)
//   - $valor: valor a registar (string)
// Retorno: void (não devolve nada)
function registarSensor($ficheiro, $valor) {
    // ===== OBTÉM O DIRETÓRIO DO FICHEIRO =====
    // dirname() extrai o caminho do diretório
    // Ex: dirname('dados/temperatura.txt') → 'dados'
    $pasta = dirname($ficheiro);
    
    // ===== CRIA A PASTA SE NÃO EXISTIR =====
    // is_dir() verifica se a pasta existe
    if (!is_dir($pasta)) {
        // mkdir() cria a pasta
        // 0777 = permissões (leitura/escrita/execução para todos)
        // true = cria pastas recursivamente (se necessário)
        mkdir($pasta, 0777, true);
    }
    
    // ===== FORMATA A LINHA =====
    // date() obtém a data/hora atual no formato 'ano-mês-dia hora:minuto:segundo'
    // '|' é o separador entre data e valor
    // trim() remove espaços em branco do valor
    // PHP_EOL = quebra de linha correta para o sistema operativo
    $linha = date('Y-m-d H:i:s') . '|' . trim($valor) . PHP_EOL;
    
    // ===== ESCREVE NO FICHEIRO =====
    // file_put_contents() escreve dados num ficheiro
    // FILE_APPEND = adiciona ao fim do ficheiro (não substitui)
    // LOCK_EX = bloqueia o ficheiro para escrita (evita conflitos)
    file_put_contents($ficheiro, $linha, FILE_APPEND | LOCK_EX);
}

// =============================================
// FUNÇÃO: lerHistorico()
// =============================================
// Lê o histórico de um sensor (últimos N registos)
// Parâmetros:
//   - $ficheiro: caminho do ficheiro (string)
//   - $limite: número máximo de registos a devolver (inteiro, padrão 50)
// Retorno: array com os registos (cada um com 'data' e 'valor')
function lerHistorico($ficheiro, $limite = 50) {
    // Inicializa o array de dados (vazio)
    $dados = [];
    
    // ===== VERIFICA SE O FICHEIRO EXISTE =====
    if (!file_exists($ficheiro)) return $dados; // Retorna array vazio
    
    // ===== LÊ TODAS AS LINHAS DO FICHEIRO =====
    // file() lê o ficheiro e retorna um array com cada linha
    // FILE_IGNORE_NEW_LINES = remove a quebra de linha no final
    // FILE_SKIP_EMPTY_LINES = ignora linhas vazias
    $linhas = file($ficheiro, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    // ===== PEGA APENAS AS ÚLTIMAS $limite LINHAS =====
    // array_slice() extrai uma parte do array
    // -$limite = pega a partir do fim
    $linhas = array_slice($linhas, -$limite);
    
    // ===== PROCESSA CADA LINHA =====
    foreach ($linhas as $linha) {
        // explode() separa a linha pelo separador '|'
        // Ex: "2026-06-26 10:30:00|23.5" → ['2026-06-26 10:30:00', '23.5']
        $partes = explode('|', $linha);
        
        // Verifica se há pelo menos 2 partes (data e valor)
        if (count($partes) >= 2) {
            // Adiciona ao array de dados
            // trim() remove espaços em branco
            $dados[] = [
                'data' => trim($partes[0]),   // Data/hora
                'valor' => trim($partes[1])    // Valor
            ];
        }
    }
    
    return $dados; // Retorna o array com os dados
}

// =============================================
// FUNÇÃO: lerValorAtual()
// =============================================
// Lê o valor mais recente de um sensor
// Parâmetros:
//   - $ficheiro: caminho do ficheiro (string)
// Retorno: string com o valor, ou null se não houver dados
function lerValorAtual($ficheiro) {
    // ===== VERIFICA SE O FICHEIRO EXISTE =====
    if (!file_exists($ficheiro)) return null;
    
    // ===== LÊ TODAS AS LINHAS =====
    $linhas = file($ficheiro, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    // ===== VERIFICA SE HÁ LINHAS =====
    if (empty($linhas)) return null;
    
    // ===== PEGA A ÚLTIMA LINHA =====
    // end() move o ponteiro do array para o último elemento e retorna-o
    $ultimaLinha = end($linhas);
    
    // ===== SEPARA A LINHA =====
    $partes = explode('|', $ultimaLinha);
    
    // ===== RETORNA O VALOR (SE EXISTIR) =====
    // isset() verifica se a posição 1 existe
    // trim() remove espaços em branco
    return isset($partes[1]) ? trim($partes[1]) : null;
}

// =============================================
// FUNÇÃO: registarAtuador()
// =============================================
// Regista o estado de um atuador
// Parâmetros:
//   - $ficheiro: caminho do ficheiro (string)
//   - $atuador: nome do atuador (string)
//   - $estado: estado a registar (string)
// Retorno: void (não devolve nada)
function registarAtuador($ficheiro, $atuador, $estado) {
    // ===== OBTÉM O DIRETÓRIO =====
    $pasta = dirname($ficheiro);
    
    // ===== CRIA A PASTA SE NÃO EXISTIR =====
    if (!is_dir($pasta)) mkdir($pasta, 0777, true);
    
    // ===== FORMATA A LINHA =====
    // Formato: atuador|estado|data
    $linha = $atuador . '|' . trim($estado) . '|' . date('Y-m-d H:i:s') . PHP_EOL;
    
    // ===== ESCREVE NO FICHEIRO =====
    file_put_contents($ficheiro, $linha, FILE_APPEND | LOCK_EX);
}

// =============================================
// FUNÇÃO: lerEstadoAtuador()
// =============================================
// Lê o estado mais recente de um atuador
// Parâmetros:
//   - $ficheiro: caminho do ficheiro (string)
//   - $atuador: nome do atuador (string)
// Retorno: string com o estado, ou null se não houver dados
function lerEstadoAtuador($ficheiro, $atuador) {
    // ===== VERIFICA SE O FICHEIRO EXISTE =====
    if (!file_exists($ficheiro)) return null;
    
    // ===== LÊ TODAS AS LINHAS =====
    $linhas = file($ficheiro, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    // ===== PERCORRE AS LINHAS DE TRÁS PARA FRENTE =====
    // count() retorna o número de elementos no array
    // O loop começa do último índice e vai até o primeiro
    for ($i = count($linhas) - 1; $i >= 0; $i--) {
        // Separa a linha
        $partes = explode('|', $linhas[$i]);
        
        // Verifica se tem 3 partes e se o atuador coincide
        if (count($partes) >= 3 && trim($partes[0]) === $atuador) {
            // Retorna o estado (posição 1)
            return trim($partes[1]);
        }
    }
    
    // Se não encontrou nenhum registo, retorna null
    return null;
}

// =============================================
// FUNÇÃO: lerHistoricoAtuador()
// =============================================
// Lê o histórico de um atuador (últimos N registos)
// Parâmetros:
//   - $ficheiro: caminho do ficheiro (string)
//   - $atuador: nome do atuador (string)
//   - $limite: número máximo de registos (inteiro, padrão 50)
// Retorno: array com os registos (cada um com 'data' e 'estado')
function lerHistoricoAtuador($ficheiro, $atuador, $limite = 50) {
    // Inicializa o array de dados
    $dados = [];
    
    // ===== VERIFICA SE O FICHEIRO EXISTE =====
    if (!file_exists($ficheiro)) return $dados;
    
    // ===== LÊ TODAS AS LINHAS =====
    $linhas = file($ficheiro, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    // ===== FILTRA APENAS AS LINHAS DO ATUADOR DESEJADO =====
    $linhasFiltradas = [];
    foreach ($linhas as $linha) {
        $partes = explode('|', $linha);
        // Verifica se tem 3 partes e se o atuador coincide
        if (count($partes) >= 3 && trim($partes[0]) === $atuador) {
            $linhasFiltradas[] = $linha; // Adiciona à lista filtrada
        }
    }
    
    // ===== PEGA APENAS AS ÚLTIMAS $limite LINHAS =====
    $linhasFiltradas = array_slice($linhasFiltradas, -$limite);
    
    // ===== PROCESSA CADA LINHA FILTRADA =====
    foreach ($linhasFiltradas as $linha) {
        $partes = explode('|', $linha);
        if (count($partes) >= 3) {
            // Adiciona ao array de dados
            $dados[] = [
                'data' => trim($partes[2]),   // Data (posição 2)
                'estado' => trim($partes[1])   // Estado (posição 1)
            ];
        }
    }
    
    return $dados; // Retorna o array com os dados
}

// =============================================
// FUNÇÃO: estaAutenticado()
// =============================================
// Verifica se o utilizador está autenticado (sessão ativa)
// Retorno: true se autenticado, false caso contrário
function estaAutenticado() {
    // Verifica se existe user_id na sessão E se não está vazio
    // isset() = existe?
    // !empty() = não está vazio?
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// =============================================
// FUNÇÃO: redirecionarSeNaoAutenticado()
// =============================================
// Redireciona para o login se o utilizador não estiver autenticado
// Usado para proteger páginas que exigem login
// Retorno: void (não devolve nada, mas pode interromper a execução com exit())
function redirecionarSeNaoAutenticado() {
    // Se NÃO estiver autenticado
    if (!estaAutenticado()) {
        // header() envia um cabeçalho HTTP
        // Location: redireciona para a página de login
        header('Location: login.php');
        // exit() interrompe a execução do script
        // Isto é importante para garantir que o redirecionamento acontece
        exit();
    }
}

// =============================================
// FUNÇÃO: validarSenhaAdmin()
// =============================================
// Valida a senha de administrador (para ações sensíveis como limpar dados)
// Parâmetros:
//   - $senha: senha em texto plano (string)
// Retorno: true se a senha coincidir com o hash, false caso contrário
function validarSenhaAdmin($senha) {
    // Hash da senha 'password' (gerado com password_hash())
    // Este hash foi gerado usando bcrypt (algoritmo de hash seguro)
    $senhaHash = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
    
    // password_verify() compara a senha em texto com o hash
    // Retorna true se coincidir, false caso contrário
    return password_verify($senha, $senhaHash);
}

// =============================================
// FUNÇÃO: hashSenha()
// =============================================
// Gera um hash seguro para uma senha (usar para criar novos utilizadores)
// Parâmetros:
//   - $senha: senha em texto plano (string)
// Retorno: string com o hash da senha (usar password_verify() para verificar)
function hashSenha($senha) {
    // password_hash() gera um hash seguro usando bcrypt
    // PASSWORD_DEFAULT = usa o algoritmo mais seguro disponível (atualmente bcrypt)
    return password_hash($senha, PASSWORD_DEFAULT);
}
?>