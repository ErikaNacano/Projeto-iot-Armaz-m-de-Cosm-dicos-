<?php
// =============================================
// INCLUSÃO E VERIFICAÇÃO DE AUTENTICAÇÃO
// =============================================

// Inclui o ficheiro 'funcoes.php' com todas as funções auxiliares
require_once 'includes/funcoes.php';

// Chama a função redirecionarSeNaoAutenticado() para verificar se o utilizador está logado
// Se não estiver autenticado, redireciona para a página de login
redirecionarSeNaoAutenticado();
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
    <title>Webcam - Armazém de Cosmédicos</title>
    
    <!-- ========================================== -->
    <!-- CSS (Folhas de Estilo)                    -->
    <!-- ========================================== -->
    
    <!-- Bootstrap 5 - Framework CSS para layout responsivo -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- CSS personalizado do projeto -->
    <link rel="stylesheet" href="css/estilo.css">
    
    <!-- Favicon (ícone da página) -->
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>✨</text></svg>">
    
    <!-- ========================================== -->
    <!-- ESTILOS ESPECÍFICOS DA WEBCAM              -->
    <!-- ========================================== -->
    <style>
        /* ========================================== */
        /* ESTILOS ESPECÍFICOS DA WEBCAM              */
        /* ========================================== */
        
        /* Container principal da webcam */
        .webcam-container {
            max-width: 640px;          /* Largura máxima */
            margin: 0 auto;            /* Centraliza horizontalmente */
            background: rgba(255,255,255,0.9); /* Fundo branco translúcido */
            border-radius: 24px;       /* Cantos arredondados */
            padding: 20px;             /* Espaçamento interno */
            box-shadow: 0 10px 40px rgba(108,60,225,0.1); /* Sombra roxa suave */
        }
        
        /* Wrapper do vídeo (mantém proporção 4:3) */
        .video-wrapper {
            position: relative;        /* Para posicionar elementos filhos */
            background: #000;          /* Fundo preto */
            border-radius: 16px;       /* Cantos arredondados */
            overflow: hidden;          /* Esconde conteúdo que ultrapassa */
            aspect-ratio: 4/3;         /* Proporção 4:3 (largura:altura) */
        }
        
        /* Elementos de vídeo e imagem */
        #video, #capturedImage {
            width: 100%;               /* Largura total do wrapper */
            height: 100%;              /* Altura total do wrapper */
            object-fit: cover;         /* Cobre o espaço sem distorcer */
            display: block;            /* Bloco (ocupa toda a largura) */
        }
        
        #capturedImage {
            display: none;             /* Escondido por padrão */
            position: absolute;        /* Posicionado sobre o vídeo */
            top: 0;                    /* Alinhado ao topo */
            left: 0;                   /* Alinhado à esquerda */
        }
        
        /* Botões da webcam */
        .webcam-controls {
            display: flex;             /* Layout flexível */
            gap: 10px;                /* Espaçamento entre botões */
            justify-content: center;   /* Centraliza os botões */
            margin-top: 20px;          /* Espaço acima */
            flex-wrap: wrap;           /* Quebra de linha em telas pequenas */
        }
        
        .btn-webcam {
            padding: 12px 30px;        /* Espaçamento interno */
            border-radius: 50px;       /* Cantos totalmente arredondados */
            font-weight: 600;          /* Negrito */
            border: none;              /* Remove a borda padrão */
            transition: all 0.3s ease; /* Animação suave para hover */
            cursor: pointer;           /* Cursor de mão ao passar por cima */
        }
        
        .btn-webcam-start {
            background: linear-gradient(135deg, #10B981, #34D399); /* Verde */
            color: white;
        }
        
        .btn-webcam-capture {
            background: linear-gradient(135deg, #6C3CE1, #8B5CF6); /* Roxo */
            color: white;
        }
        
        .btn-webcam-stop {
            background: linear-gradient(135deg, #EF4444, #F87171); /* Vermelho */
            color: white;
        }
        
        .btn-webcam:hover {
            transform: translateY(-2px); /* Eleva o botão */
            box-shadow: 0 8px 25px rgba(0,0,0,0.2); /* Sombra mais forte */
        }
        
        .btn-webcam:disabled {
            opacity: 0.5;              /* Meio transparente */
            cursor: not-allowed;       /* Cursor de "não permitido" */
            transform: none !important; /* Remove a elevação */
        }
        
        /* Status da webcam */
        .status-webcam {
            text-align: center;        /* Centralizado */
            margin-top: 15px;          /* Espaço acima */
            padding: 10px;             /* Espaçamento interno */
            border-radius: 12px;       /* Cantos arredondados */
            background: rgba(108,60,225,0.05); /* Fundo roxo transparente */
            color: #4a4a6a;            /* Cor do texto */
        }
        
        /* Última captura */
        .last-capture {
            margin-top: 20px;          /* Espaço acima */
            padding: 15px;             /* Espaçamento interno */
            background: rgba(255,255,255,0.7); /* Fundo branco translúcido */
            border-radius: 16px;       /* Cantos arredondados */
            border: 1px solid rgba(108,60,225,0.1); /* Borda roxa suave */
        }
        
        .last-capture img {
            max-width: 100%;           /* Largura máxima */
            border-radius: 12px;       /* Cantos arredondados */
        }
        
        /* Spinner de loading */
        .loading-spinner {
            display: none;             /* Escondido por padrão */
            text-align: center;        /* Centralizado */
            padding: 10px;             /* Espaçamento interno */
        }
        
        .spinner {
            width: 40px;               /* Largura */
            height: 40px;              /* Altura */
            border: 4px solid rgba(108,60,225,0.1); /* Borda transparente */
            border-top: 4px solid #6C3CE1; /* Borda superior roxa */
            border-radius: 50%;        /* Forma circular */
            animation: spin 1s linear infinite; /* Animação de rotação */
            margin: 0 auto;            /* Centraliza */
        }
        
        /* Animação do spinner */
        @keyframes spin {
            0% { transform: rotate(0deg); }   /* Começa em 0 graus */
            100% { transform: rotate(360deg); } /* Termina em 360 graus (rotação completa) */
        }
        
        /* Botão "Voltar" da webcam */
        .btn-voltar-webcam {
            display: inline-block;     /* Bloco inline */
            padding: 10px 24px;        /* Espaçamento interno */
            border-radius: 50px;       /* Cantos arredondados */
            background: rgba(108,60,225,0.08); /* Fundo roxo transparente */
            color: #6C3CE1;            /* Cor roxa */
            text-decoration: none;     /* Remove sublinhado */
            font-weight: 500;          /* Peso médio */
            transition: all 0.3s ease; /* Animação suave */
            border: 1px solid rgba(108,60,225,0.15); /* Borda roxa suave */
        }
        
        .btn-voltar-webcam:hover {
            background: rgba(108,60,225,0.15); /* Fundo mais escuro */
            transform: translateX(-3px); /* Move ligeiramente para a esquerda */
            color: #6C3CE1;            /* Mantém a cor */
        }
        
        /* Informação sobre o DroidCam */
        .droidcam-info {
            background: rgba(16,185,129,0.08); /* Fundo verde transparente */
            border-radius: 12px;       /* Cantos arredondados */
            padding: 15px;             /* Espaçamento interno */
            margin-bottom: 15px;       /* Espaço abaixo */
            text-align: center;        /* Centralizado */
            border: 1px solid rgba(16,185,129,0.2); /* Borda verde suave */
        }
        
        .droidcam-info strong {
            color: #10B981;            /* Cor verde */
        }
        
        /* Contador de fotos */
        .contador-fotos {
            text-align: center;        /* Centralizado */
            margin-top: 15px;          /* Espaço acima */
            padding: 10px;             /* Espaçamento interno */
            background: rgba(108,60,225,0.05); /* Fundo roxo transparente */
            border-radius: 12px;       /* Cantos arredondados */
            color: #4a4a6a;            /* Cor do texto */
        }
        
        .contador-fotos span {
            font-weight: bold;         /* Negrito */
            color: #6C3CE1;            /* Cor roxa */
            font-size: 20px;           /* Tamanho grande */
        }
    </style>
</head>

<!-- ========================================== -->
<!-- CORPO DA PÁGINA (BODY)                    -->
<!-- ========================================== -->

<body>
    <!-- ========================================== -->
    <!-- ESTRUTURA DA PÁGINA                       -->
    <!-- ========================================== -->
    
    <!-- Wrapper = contêiner flexível para o layout -->
    <div class="wrapper">
        
        <!-- ========================================== -->
        <!-- NAVBAR                                     -->
        <!-- ========================================== -->
        <nav class="navbar navbar-custom navbar-expand flex-shrink-0">
            <div class="container">
                <!-- Logo / Nome do sistema -->
                <a class="navbar-brand fw-bold" href="dashboard.php">✨ Armazém de Cosmédicos</a>
                <div class="d-flex gap-2 align-items-center">
                    <!-- Botão "Voltar" para o dashboard -->
                    <a href="dashboard.php" class="btn-voltar-webcam">← Voltar</a>
                    <!-- Botão "Sair" (logout) -->
                    <a href="logout.php" class="btn-nav btn-nav-danger">🚪 Sair</a>
                </div>
            </div>
        </nav>

        <!-- ========================================== -->
        <!-- CONTEÚDO PRINCIPAL                         -->
        <!-- ========================================== -->
        <!-- container = contêiner centralizado -->
        <!-- mt-4 = margem superior -->
        <!-- style="flex: 1 0 auto; padding-bottom: 80px;" = espaço para o footer -->
        <div class="container mt-4" style="flex: 1 0 auto; padding-bottom: 80px;">
            
            <!-- Título -->
            <h1 class="titulo-principal text-center mb-4">📷 Webcam</h1>
            
            <!-- ========================================== -->
            <!-- CONTAINER DA WEBCAM                        -->
            <!-- ========================================== -->
            <div class="webcam-container">
                
                <!-- Informação sobre DroidCam -->
                <div class="droidcam-info">
                    📱 <strong>DroidCam / Webcam</strong><br>
                    <small style="color:#6a6a8a;">Conecte a webcam e clique em "Iniciar"</small>
                </div>

                <!-- ========================================== -->
                <!-- ÁREA DO VÍDEO E CAPTURA                    -->
                <!-- ========================================== -->
                <div class="video-wrapper">
                    <!-- Elemento de vídeo (exibe a webcam) -->
                    <!-- autoplay = reproduz automaticamente -->
                    <!-- playsinline = reproduz no mesmo local (não abre em tela cheia) -->
                    <video id="video" autoplay playsinline></video>
                    
                    <!-- Imagem da captura (sobrepõe o vídeo) -->
                    <img id="capturedImage" src="#" alt="Última captura" data-src="">
                </div>

                <!-- ========================================== -->
                <!-- BOTÕES DE CONTROLO                         -->
                <!-- ========================================== -->
                <div class="webcam-controls">
                    <!-- Botão "Iniciar" (verde) -->
                    <button id="startBtn" class="btn-webcam btn-webcam-start">▶ Iniciar</button>
                    <!-- Botão "Capturar" (roxo) - desativado inicialmente -->
                    <button id="captureBtn" class="btn-webcam btn-webcam-capture" disabled>📸 Capturar</button>
                    <!-- Botão "Parar" (vermelho) - desativado inicialmente -->
                    <button id="stopBtn" class="btn-webcam btn-webcam-stop" disabled>⏹ Parar</button>
                </div>

                <!-- ========================================== -->
                <!-- STATUS                                     -->
                <!-- ========================================== -->
                <div id="status" class="status-webcam">Aguardando início...</div>
                
                <!-- ========================================== -->
                <!-- LOADING SPINNER                            -->
                <!-- ========================================== -->
                <div id="loading" class="loading-spinner">
                    <div class="spinner"></div>
                    <p style="margin-top:10px; color:#6a6a8a;">Enviando imagem...</p>
                </div>

                <!-- ========================================== -->
                <!-- CONTADOR DE FOTOS                          -->
                <!-- ========================================== -->
                <div class="contador-fotos">
                    📸 Total de fotos: <span id="totalFotos">0</span>
                </div>

                <!-- ========================================== -->
                <!-- ÚLTIMA CAPTURA                             -->
                <!-- ========================================== -->
                <div class="last-capture">
                    <p style="color:#4a4a6a; font-weight:600; font-size: 0.83em;">📊 Última Captura</p>
                    <div id="lastCaptureContainer">
                        <p style="color:#6a6a8a;">Nenhuma imagem capturada ainda.</p>
                        <!-- Imagem da última captura -->
                        <!-- display:none = escondida inicialmente -->
                        <img id="lastCapture" src="#" alt="Última captura salva" style="display:none; max-width:100%;" data-src="">
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================== -->
        <!-- FOOTER                                     -->
        <!-- ========================================== -->
        <footer class="footer-glow">
            <p>© 2026 - <span>Armazém de Cosmédicos</span> - Webcam</p>
        </footer>
    </div>

    <!-- ========================================== -->
    <!-- JAVASCRIPT - WEBCAM E CAPTURA             -->
    <!-- ========================================== -->
    <script>
    // ============================================
    // REFERÊNCIAS AOS ELEMENTOS HTML
    // ============================================
    // document.getElementById() = procura um elemento pelo seu id
    // Guarda as referências em variáveis para usar depois
    const video = document.getElementById('video');
    const capturedImage = document.getElementById('capturedImage');
    const startBtn = document.getElementById('startBtn');
    const captureBtn = document.getElementById('captureBtn');
    const stopBtn = document.getElementById('stopBtn');
    const statusDiv = document.getElementById('status');
    const loadingDiv = document.getElementById('loading');
    const lastCaptureImg = document.getElementById('lastCapture');
    const lastCaptureContainer = document.getElementById('lastCaptureContainer');
    const totalFotosSpan = document.getElementById('totalFotos');

    // ============================================
    // VARIÁVEIS DE ESTADO
    // ============================================
    let stream = null;        // Fluxo de vídeo da webcam (inicialmente vazio)
    let isCapturing = false;  // Indica se a webcam está ativa (inicialmente falsa)

    // ============================================
    // FUNÇÃO: ATUALIZAR CONTADOR DE FOTOS
    // ============================================
    function atualizarContadorFotos() {
        // fetch() faz uma requisição HTTP para a API
        fetch('api.php?acao=contar_fotos')
            // .then() é executado quando a resposta chega
            .then(response => response.json()) // Converte para JSON
            .then(data => {
                if (data.sucesso) {
                    // Atualiza o texto do elemento com o total
                    totalFotosSpan.textContent = data.total;
                }
            })
            .catch(error => console.error('Erro ao atualizar contador:', error));
    }

    // ============================================
    // FUNÇÃO: INICIAR WEBCAM
    // ============================================
    // async = a função pode usar 'await' (esperar por operações assíncronas)
    async function startWebcam() {
        try {
            // Atualiza o status
            statusDiv.textContent = '🔄 Solicitando acesso à webcam...';
            
            // ===== VERIFICA SE O NAVEGADOR SUPORTA WEBCAM =====
            // navigator.mediaDevices é a API de dispositivos multimédia
            // getUserMedia é o método para aceder à câmera/microfone
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                // Se não suportar, lança um erro
                throw new Error('Navegador não suporta webcam');
            }

            // ===== SOLICITA ACESSO À CÂMERA =====
            // await = espera pela promessa (operação assíncrona)
            // getUserMedia() pede permissão ao utilizador para aceder à câmera
            stream = await navigator.mediaDevices.getUserMedia({
                video: { 
                    width: { ideal: 640 },  // Largura ideal
                    height: { ideal: 480 }  // Altura ideal
                },
                audio: false // Não solicita áudio (apenas vídeo)
            });

            // ===== CONECTA O FLUXO DE VÍDEO AO ELEMENTO <video> =====
            // srcObject = fonte do vídeo (o fluxo da webcam)
            video.srcObject = stream;
            // play() inicia a reprodução do vídeo
            await video.play();

            // ===== ATUALIZA STATUS E BOTÕES =====
            statusDiv.textContent = '✅ Webcam ativa!';
            statusDiv.style.background = 'rgba(16,185,129,0.1)'; // Fundo verde
            statusDiv.style.color = '#065F46'; // Texto verde escuro
            
            startBtn.disabled = true;   // Desativa o botão "Iniciar"
            captureBtn.disabled = false; // Ativa o botão "Capturar"
            stopBtn.disabled = false;    // Ativa o botão "Parar"
            isCapturing = true;          // Marca que a webcam está ativa

            // Carrega a última captura e o contador
            fetchLastCapture();
            atualizarContadorFotos();

        } catch (error) {
            // ===== TRATAMENTO DE ERROS =====
            console.error('Erro:', error);
            
            // Mensagem de erro amigável conforme o tipo de erro
            let mensagem = '❌ Erro ao acessar webcam: ';
            if (error.name === 'NotAllowedError' || error.name === 'PermissionDeniedError') {
                mensagem += 'Permissão negada. Clique no cadeado 🔒 e permita a câmera.';
            } else if (error.name === 'NotFoundError' || error.name === 'DevicesNotFoundError') {
                mensagem += 'Nenhuma webcam encontrada. Verifique o DroidCam Client.';
            } else {
                mensagem += error.message;
            }
            statusDiv.textContent = mensagem;
            statusDiv.style.background = 'rgba(239,68,68,0.1)'; // Fundo vermelho
            statusDiv.style.color = '#DC2626'; // Texto vermelho
        }
    }

    // ============================================
    // FUNÇÃO: CAPTURAR IMAGEM
    // ============================================
    function captureImage() {
        // Verifica se a webcam está ativa
        if (!isCapturing || !video.srcObject) {
            alert('Clique em "Iniciar" primeiro!');
            return;
        }

        // ===== CRIA UM CANVAS =====
        // Canvas = elemento HTML para desenho gráfico
        const canvas = document.createElement('canvas');
        // Define a largura do canvas (usa a resolução do vídeo)
        canvas.width = video.videoWidth || 640;
        canvas.height = video.videoHeight || 480;
        
        // ===== DESENHA O FRAME ATUAL DO VÍDEO NO CANVAS =====
        const context = canvas.getContext('2d');
        // drawImage() desenha o vídeo no canvas
        context.drawImage(video, 0, 0, canvas.width, canvas.height);

        // ===== CONVERTE O CANVAS PARA BASE64 =====
        // toDataURL() converte o canvas para uma string base64
        // 'image/jpeg' = formato JPEG, 0.9 = qualidade (90%)
        const imageData = canvas.toDataURL('image/jpeg', 0.9);
        
        // Mostra a imagem capturada no elemento <img>
        capturedImage.src = imageData;
        capturedImage.style.display = 'block'; // Torna visível
        
        // Envia a imagem para o servidor
        sendToServer(imageData);
    }

    // ============================================
    // FUNÇÃO: ENVIAR IMAGEM PARA O SERVIDOR
    // ============================================
    // async = função assíncrona
    async function sendToServer(imageData) {
        // Mostra o spinner de loading
        loadingDiv.style.display = 'block';
        statusDiv.textContent = '📤 Enviando imagem...';

        try {
            // ===== EXTRAI APENAS OS DADOS BASE64 =====
            // O formato é: "data:image/jpeg;base64,/9j/4AAQ..."
            // split(',') separa pelo primeiro ',' e pega a segunda parte
            const base64Data = imageData.split(',')[1];
            
            // ===== CRIA UM FORMULÁRIO PARA ENVIAR =====
            const formData = new FormData();
            formData.append('image', base64Data); // Dados da imagem
            formData.append('timestamp', new Date().toISOString()); // Data/hora

            // ===== ENVIA PARA A API =====
            const response = await fetch('api.php?acao=webcam_upload', {
                method: 'POST',     // Método POST
                body: formData      // Corpo da requisição (os dados)
            });

            // ===== PROCESSA A RESPOSTA =====
            const result = await response.json();

            if (result.success) {
                // Sucesso
                statusDiv.textContent = '✅ Imagem enviada com sucesso!';
                statusDiv.style.background = 'rgba(16,185,129,0.1)';
                statusDiv.style.color = '#065F46';
                fetchLastCapture(); // Atualiza a última captura
                atualizarContadorFotos(); // Atualiza o contador
                
                // Tenta atualizar o dashboard pai (se aberto em popup)
                if (window.opener && !window.opener.closed) {
                    if (typeof window.opener.atualizarContadorFotos === 'function') {
                        window.opener.atualizarContadorFotos();
                    }
                }
            } else {
                // Erro
                statusDiv.textContent = '❌ Erro: ' + (result.error || 'Falha ao enviar');
                statusDiv.style.background = 'rgba(239,68,68,0.1)';
                statusDiv.style.color = '#DC2626';
            }

        } catch (error) {
            // Erro na requisição
            console.error('Erro ao enviar:', error);
            statusDiv.textContent = '❌ Erro ao enviar: ' + error.message;
        } finally {
            // Esconde o spinner (seja sucesso ou erro)
            loadingDiv.style.display = 'none';
        }
    }

    // ============================================
    // FUNÇÃO: BUSCAR ÚLTIMA CAPTURA
    // ============================================
    async function fetchLastCapture() {
        try {
            // Requisição para obter a última captura
            const response = await fetch('api.php?acao=webcam_last');
            const result = await response.json();
            
            if (result.success && result.image) {
                // Concatena o prefixo base64 com os dados
                lastCaptureImg.src = 'data:image/jpeg;base64,' + result.image;
                lastCaptureImg.style.display = 'block'; // Torna visível
                // Esconde o texto "Nenhuma imagem capturada ainda"
                document.querySelector('#lastCaptureContainer p').style.display = 'none';
            }
        } catch (error) {
            console.error('Erro ao buscar última captura:', error);
        }
    }

    // ============================================
    // FUNÇÃO: PARAR WEBCAM
    // ============================================
    function stopWebcam() {
        // ===== PARA TODAS AS TRACKS DO FLUXO DE VÍDEO =====
        if (stream) {
            // getTracks() obtém todas as faixas (vídeo, áudio)
            // forEach() percorre cada faixa
            stream.getTracks().forEach(track => {
                track.stop(); // Para cada faixa
            });
            stream = null; // Limpa a referência
        }
        
        // ===== LIMPA O VÍDEO =====
        video.srcObject = null;
        isCapturing = false; // Marca que a webcam não está mais ativa
        
        // ===== ATUALIZA BOTÕES =====
        startBtn.disabled = false;  // Ativa o botão "Iniciar"
        captureBtn.disabled = true;  // Desativa o botão "Capturar"
        stopBtn.disabled = true;     // Desativa o botão "Parar"
        
        // ===== ATUALIZA STATUS =====
        statusDiv.textContent = '⏹ Webcam parada';
        statusDiv.style.background = 'rgba(108,60,225,0.05)';
        statusDiv.style.color = '#4a4a6a';
        capturedImage.style.display = 'none'; // Esconde a imagem capturada
    }

    // ============================================
    // EVENT LISTENERS (OUVIDORES DE EVENTOS)
    // ============================================
    // addEventListener() executa uma função quando um evento ocorre
    // 'click' = quando o botão é clicado
    startBtn.addEventListener('click', startWebcam);
    captureBtn.addEventListener('click', captureImage);
    stopBtn.addEventListener('click', stopWebcam);

    // ============================================
    // INICIALIZAÇÃO
    // ============================================
    // Carrega a última captura ao abrir a página
    fetchLastCapture();
    // Atualiza o contador de fotos
    atualizarContadorFotos();
    // setInterval() executa a função a cada 10 segundos
    setInterval(atualizarContadorFotos, 10000); // 10000 ms = 10 segundos
    </script>
</body>
</html>
               