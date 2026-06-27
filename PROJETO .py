"""""
CONTROLAR LUMINUSIDADE

1º- RP LIGA e prepara os pinos(leds como said e sensor entrada)
2ºsensor faz leitura
3º-desisao da cor do led que vai ligar
4º da hora certa
5º - codfica texto e envia para a api
6º espera 1 min e repete

SENSOR-luminusidade LDR
ATUADOR-semfro

LIGACOES

semafro
GND GND(pino9)
G   GPIO22(pino15)
Y   GPIO27(pino13)
R   GPIO17(pino11)

ldr
GND GND(pino 14)
VCC 3.3(pino1)
s   GPIO18(pino 12)
"""

import time #gerir tempo (sleep)
import requests #pedidos HTTP(get)
import RPi.GPIO as GPIO#controrlar pinos fisicos do RP
from datetime import datetime, timezone #data e hosta
import ntplib #comunicacos NTP
import urllib.parse  # Permite codificar texto para URLs

# Configuracao WiFi e API

URL = "http://iot.dei.estg.ipleiria.pt" #api
PORTO = 80#porta de rede que o programa vai usar para comunicar com o servidor

# configuracao dos pinos do RP -
VERMELHO = 17 # pino 11
AMARELO = 27 # pino 13
VERDE = 22 # pino 15
SENSOR = 18 # pino 12

# inicializacoo da biblioteca GPIO
GPIO.setmode(GPIO.BCM)#chamar pinos pelo nome gpio


# configurar leds como saidas e sensor como entrada
GPIO.setup(VERMELHO, GPIO.OUT) #gpio 17 
GPIO.setup(AMARELO, GPIO.OUT) #gpio 27 
GPIO.setup(VERDE, GPIO.OUT) #gpio 22 
GPIO.setup(SENSOR, GPIO.IN) # gpio 18 

# funcoes de comunicacao e tempo 
def http_get(path): #funcao que aceita argumento path que tem inormacoes do sensor
 #Envia os dados para o servidor através de um pedido get
 try:
  response = requests.get(URL + path, timeout=5)#junta URL da api como path que cria pedido HTTP GET
  print(f"GET {path} - Status: {response.status_code} - Resposta: {response.text}")#foi bem sucedido o pedido ou nao
  return response.text#respsota do servidor para o programa
 except Exception as e:#caso pedido nao corra bem
  print(f"Erro ao enviar dados HTTP: {e}")
  return None

#obtem a data e hora exatas atraves NTP 
def update_time():
 
 try:
  client = ntplib.NTPClient()#cria cliente NTP
  response = client.request('ntp.ipleiria.pt', version=3)#envia pedido para o serviidpr
  return datetime.utcfromtimestamp(response.tx_time).strftime('%Y-%m-%d %H:%M:%S')#converte a hora 
 
 except:
 # salvaguarda se a rede falhar temporariamente, usa a hora do sistema
  return datetime.now().strftime('%Y-%m-%d %H:%M:%S')
 


print(" A monitorizar a luminosidade")

try:
  while True:
    # 1 - pouca luz (sensor ativo / fraco), 0 -muita luz (forte)
    nivel_luz = GPIO.input(SENSOR) 
    
    # logica de controlo do semaforo 
    if nivel_luz == 1:
      estado = "VERMELHO"   #  "FRACO"
      GPIO.output(VERMELHO, GPIO.HIGH)
      GPIO.output(AMARELO, GPIO.LOW)
      GPIO.output(VERDE, GPIO.LOW)
    else:
      estado = "VERDE"      #  "FORTE"
      GPIO.output(VERMELHO, GPIO.LOW)
      GPIO.output(AMARELO, GPIO.LOW)
      GPIO.output(VERDE, GPIO.HIGH)

    # Mostra o estado atual no terminal do RP
    print(f"Luz: {estado} | Binário: {nivel_luz}")
    
    # atualiza a hora por NTP
    hora_atual = update_time()

    # codifica a string da hora para ser segura num URL ( transforma espaços em %20)
    hora_encoded = urllib.parse.quote(hora_atual)

    estado_encoded = urllib.parse.quote(estado)#transforma texto (verde/vermelho) para ser enviado por url
    #cor_encoded = urllib.parse.quote(cor_led)
    
    # cria o caminho para enviar à API
    path_api = f"/ti/ti035/api.php?acao=dados_raspberry&luz={nivel_luz}&estado={estado_encoded}&hora={hora_encoded}"

    
    # Envia para o Dashboard
    http_get(path_api)
    
    # espera 60 segundos antes de fazer uma nova leitura
    time.sleep(60)

except KeyboardInterrupt: #carregar controlc para imterromper ciclo
 print("\nPrograma terminado pelo utilizador.")
finally:
 # Desliga os LEDs e liberta os pinos de forma segura ao fechar o programa
 GPIO.cleanup()