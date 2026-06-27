/*COMTROLAR TEMPERATURA E HUMIDADE

1º - liga á rede e procura hora via NTP
2º -snsor mede a temperatura e humidade
3º- verifica se temperatura esta acima ou abixo do limite
4º-os valores sao enviados para o servidor
5º-espera 15 segundos e faz tudo de novo

SENSOR-temperatura e luminusidade DHT11
ATUADOR- ventoinha MODULO L9110S


LIGACOES
dht
VCC   VCC
DATA  ~4
GND   GND

mudulo l9110s
VCC 5v
GND GND
INA ~5
INB 6

*/









//includes
#include <WiFiNINA.h>//permite conectar à internet a placa
#include <ArduinoHttpClient.h>// permitir que o seu microcontrolador se comunique facilmente com servidores na internet
#include <DHT.h>//fornece comandos simples e funções prontas para ler dados de temperatura e humidade de sensores DHT
#include <NTPClient.h>// conectarem-se à internet e obterem a data e a hora exatas em tempo real através do protocolo NTP (Network Time Protocol)
#include <WiFiUdp.h> //enviem e recebam dados sem fio usando o protocolo UDP (User Datagram Protocol) através de uma rede Wi-Fi 
#include <TimeLib.h>//  fornece funções para ler e manipular horas, datas e segundos, além de facilitar a sincronização do tempo com módulos de relógio (RTC), servidores de rede (NTP) ou GPS.

////credenciais da rede Wi-Fi
char SSID[] = "labs";//nome rede
char PASS_WIFI[] = "1nv3nt@r2023_IPLEIRIA";//passe rede
int status = WL_IDLE_STATUS;// usada para inicializar a variável de ligação à rede, definindo o estado inicial da placa como ocioso/a aguardar a conexão WiFi (com o código 0) antes de iniciar o processo de autenticação.

//endereço IP do servidor HTTP (computador com Uniform Server)
char HOST[] = "iot.dei.estg.ipleiria.pt"; //servidor
int PORTO = 80; //porta pre defenida

 //pino e tipo do sensor DHT
#define DHTPIN 4// // pino digital onde está ligado o sensor
#define DHTTYPE DHT11// modelo do sensor DHT
DHT dht(DHTPIN, DHTTYPE);// instância do sensor DHT

#define MOTOR_INA 5 // pino PWM (~5)
#define MOTOR_INB 6// pino digital (6)
#define TEMP_LIMITE 27.0   // liga acima de 27°C


 //Estado do motor (evita enviar à API repetidamente)
bool motorLigado = false;

///cliente UDP e servidor NTP para obter a hora atual
WiFiUDP clienteUDP;//  cria um objeto que permite ao Arduino comunicar pelo protocolo UDP através do wifi e vai busvar hora ao servidor
char NTP_SERVER[] = "ntp.ipleiria.pt"; // endereço do servidor de horas do IPLeiria
NTPClient clienteNTP(clienteUDP, NTP_SERVER, 3600);//usa o cabo UDP para falar com o servidor NTP e dar a hora de portugal =UTC+1 (3600 segundos)

 //funcao que obtem a data e hora atual via NTP
//  "YYYY-MM-DD HH:MM:SS"
void update_time(char *datahora) {//funcao que recebe um array e guarda a data e hora
  clienteNTP.update();//contacta o servidor NTP e atualiza a hora
  unsigned long epochTime = clienteNTP.getEpochTime(); //obtem a hora em formato epoch ( número de segundos desde 1 de Janeiro de 1970)
  sprintf(datahora, "%02d-%02d-%02d %02d:%02d:%02d",//imprime e gaurda no datahora
    year(epochTime), month(epochTime), day(epochTime),//converte epoch para texto
    hour(epochTime), minute(epochTime), second(epochTime));
}

//funcao que envia um pedido HTTP POST para a API

void post2API(String nome, String valor, String hora) { //nome do sensor, valor lido , data

 //Clientes para comunicação wifi e HTTP
  WiFiClient clienteWifi; //Cria um objeto que permite ao arduino comunicar pelo protocolo TCP através do WiFi usado pelo HttpClient para enviar os dados de temperatura e humidade para a API 
  HttpClient clienteHTTP = HttpClient(clienteWifi, HOST, PORTO);
   //(clienteWifi é a ligacao
 // HOST ip do servidor
 //PORTO é a variável que guarda o número do porto TCP do servidor HTTP

  String URLPath = "/ti/ti035/api.php?acao=registar"; //caminho para o ficheiro api.php dentro do servidor
  String contentType = "application/x-www-form-urlencoded"; //envia paea a api o nome do sensor, o valor olido e a dataehora
  String body = "nome=" + nome + "&valor=" + valor + "&hora=" + hora;//contrucao do body com  nome, valor e hora

//Executa o pedido POST
  clienteHTTP.post(URLPath, contentType, body);//envia o pedido para o URLPath, noformato contentType os dados body
//Lê e imprime a resposta do servidor
  int codigoEstado = clienteHTTP.responseStatusCode(); //le o código que o servidor devolve
  String resposta = clienteHTTP.responseBody(); //le o texto que o servidor devove


  Serial.print("Código de estado: ");//codogo http
  Serial.println(codigoEstado);
  Serial.print("Resposta: ");
  Serial.println(resposta);

  clienteHTTP.stop();//fecga ligacao
}
//estado vntilador api
void atualizarVentiladorAPI(String estado) {
  Serial.println("A enviar ventilador: " + estado);

  WiFiClient clienteWifi;//ceia objeto tcp para configuarar wifi
  HttpClient clienteHTTP = HttpClient(clienteWifi, HOST, PORTO);//configura o HTTP com o wifi, enferco e porta

  String URLPath = "/ti/ti035/api.php?acao=registar_atuador";//caminho
  String contentType = "application/x-www-form-urlencoded";//conteudo pedido
  String body = "atuador=ventilador&estado=" + estado;//orgasniza dados e envia estado

  clienteHTTP.post(URLPath, contentType, body);//executa e envia pedido HTTP POst com o caminho, topo de cinteudo e dados


  int codigo = clienteHTTP.responseStatusCode();//guarda codigo de estado
  String resposta = clienteHTTP.responseBody();//guarda resposta em texto enciadapelo servidor


  Serial.print("Ventilador API: ");
  Serial.print(codigo);//mostra codigo http
  Serial.print(" | ");
  Serial.println(resposta);//mostra texto resposta

  clienteHTTP.stop();//fecha ligacao http
}
//controlar motor pela temperatura
void controlarMotor(float temperatura) { 
  if (temperatura > TEMP_LIMITE && !motorLigado) {//se a temperatura for maior que o limite e o motor nao estiver ligado
    analogWrite(MOTOR_INA, 200);//liga o motor na intensidade 200
    motorLigado = true;//atualiza variavel de estado para ligado
    Serial.println("Motor: ON");//improme on
    atualizarVentiladorAPI("ON");//comunica que esta ligado
  } else if (temperatura <= TEMP_LIMITE && motorLigado) {//caso contario
    analogWrite(MOTOR_INA, 0);//desliga a ventoinha
    motorLigado = false;//atualiza a variavel para desligada
    Serial.println("Motor: OFF");//imprime off
    atualizarVentiladorAPI("OFF");//comunica que edsta off
  }
}

void setup() {
  //inicializa comunicacao em serie
  Serial.begin(115200);//Inicia a comunicação série entre o Arduino e o computador. O 115200 é a velocidade de comunicação em baud rate (bits por segundo). O monitor série do Arduino IDE tem de estar na mesma velocidade senão o texto aparece ilegível.
  while (!Serial);//Espera até o monitor série estar pronto 

 //Liga à rede Wi-Fi
  Serial.print("Connecting to ");
  Serial.println(SSID); //escreve o nome da rede

  while (status != WL_CONNECTED) { //enquanto nao estiver ligado ao wifi continua a tentar
   
    status = WiFi.begin(SSID, PASS_WIFI);//Tenta ligar ao wifi com o nome da rede e a password
    Serial.print(".");
    delay(250);//espera 250ms entre cada ligacao
  }

  Serial.println("\nWi-Fi Connected!");
  //informacoes de wifi
  Serial.print("IP Address: ");//ip
  Serial.println(WiFi.localIP());
  Serial.print("NETMASK: ");//mascara
  Serial.println(WiFi.subnetMask());
  Serial.print("GATEWAY: ");//porta
  Serial.println(WiFi.gatewayIP());
  Serial.print("RSSI: ");//potencia
  Serial.print(WiFi.RSSI());
  Serial.println(" dBm");
  Serial.println("\n pedidos POST \n");

 // Inicializa o sensor DHT
  dht.begin();

//Inicializa o cliente NTP
  clienteNTP.begin();
  delay(2000);
  clienteNTP.update();//pedido ao servidor
  delay(1000);

// Define pinos do motor como saída
  pinMode(MOTOR_INA, OUTPUT);// desbloqueia o pino 5 para usar com analogWrite
  pinMode(MOTOR_INB, OUTPUT);// desbloqueia o pino 6 para usar com digitalWrite
  digitalWrite(MOTOR_INB, LOW); // define o sentido de rotação (fixo)
  // Atualiza o NTP uma vez para garantir que a hora está sincronizada
  clienteNTP.update();


  //  inicializar estado do motor com a temperatura real ao arrancar
  delay(2000); // espera o DHT estabilizar
  float tempInicial = dht.readTemperature();//faz primeira leitura e gaurda
  if (!isnan(tempInicial)) {//se a temperatura nao for invalida
    Serial.print("Temperatura inicial: ");
    Serial.println(tempInicial);
    if (tempInicial > TEMP_LIMITE) {//temepratura maior que limite
      analogWrite(MOTOR_INA, 200);//liga
      motorLigado = true;//atualiza
      Serial.println("Motor: ON ");//escreve on
      atualizarVentiladorAPI("ON");//envia on
    } else {
      analogWrite(MOTOR_INA, 0);//desliga
      motorLigado = false;//garante como desligasa
      Serial.println("Motor: OFF ");//escreev desliga
      atualizarVentiladorAPI("OFF");//envia desliga
    }
  }
}

void loop() {
  //Lê a temperatura e humidade do sensor DHT e guarda na 'temperatura
  float temperatura = dht.readTemperature();
  //le a humidade atual do dht em percentagem e guarda na 'humidade
  float humidade = dht.readHumidity();

// Verifica se as leituras são válidas 
  if (isnan(temperatura) || isnan(humidade)) {//devolveu um valor inválido
    Serial.println("Falha ao ler o sensor DHT!");
    delay(1000);
    return;
  }

  Serial.print("Temperatura: ");
  Serial.print(temperatura);
  Serial.println(" °C");

  Serial.print("Humidade: ");
  Serial.print(humidade);
  Serial.println(" %");

  controlarMotor(temperatura); //chamada da funcao para a vemtoinha rodar

 //Obtém a data e hora atual via NTP
  char datahora[20];//cria array de 20 caracteres para guardar data e hora
  update_time(datahora);//garda a hora na variavel datahora
  Serial.print("Data Atual: ");
  Serial.println(datahora);

  post2API("temperatura", String(temperatura), String(datahora));//envia a temperatura
  post2API("humidade", String(humidade), String(datahora));//envia a humidade

  delay(15000);//espera 15 s
}