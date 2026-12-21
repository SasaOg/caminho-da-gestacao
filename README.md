# Caminho da Gestação

Acompanhamento do pré-natal para pessoas que gestam. O sistema lembra cada consulta, facilita o reagendamento e ajuda a equipe de saúde a chegar primeiro em quem mais precisa.

Projeto individual do **Hackathon Tech Girls**, tema **Saúde Pública**.

- **Site:** https://sarahogbonna1796853982643.2090238.meusitehostgator.com.br
- **Versão app (o módulo dentro do Meu SUS Digital):** [/demo/app.php](https://sarahogbonna1796853982643.2090238.meusitehostgator.com.br/demo/app.php)
- **Demonstração do WhatsApp:** [/demo/](https://sarahogbonna1796853982643.2090238.meusitehostgator.com.br/demo/)

> Protótipo com **dados fictícios**. Nenhum nome, CPF ou informação de saúde é de pessoa real. O sistema não substitui o acompanhamento da equipe de saúde. Em emergência, ligue 192 (SAMU).

---

## O problema

O Ministério da Saúde recomenda começar o pré-natal até a 12ª semana e fazer pelo menos 7 consultas. Mesmo assim, segundo o SINASC 2025, **1 em cada 5 bebês no Brasil nasce sem as 7 consultas**. Em Roraima, são **mais de 4 em cada 10**.

Os motivos vão além da falta de vaga: dificuldade para agendar, transporte, horário de atendimento, trabalho ou escola, falta de apoio e não saber da importância do pré-natal (pesquisa Nascer no Brasil, Fiocruz). Quando a pessoa falta, muitas vezes ninguém fica sabendo por quê, e ela some do acompanhamento.

## A solução

Um módulo de acompanhamento do pré-natal pensado para entrar no **Meu SUS Digital**, ao lado da Caderneta da Gestante. Assim a pessoa não precisa instalar mais um aplicativo. Ele tem três visões.

### Pessoa gestante
- Vê as semanas de gestação, as consultas feitas, a data prevista do parto e o seu caminho por trimestre.
- **Confirma a presença com um toque** pelo lembrete ou pelo app.
- **Reagenda sozinha**, sem enfrentar fila. Ela escolhe o motivo (horário, transporte, trabalho, filhos ou outro) e um novo horário.
- Conforme o motivo, recebe orientação de apoio: transporte sanitário, TFD, direitos de quem trabalha, com o telefone da unidade.
- Vê o que levar na consulta e o contato da unidade.
- Escolhe por onde quer receber os lembretes (WhatsApp, e-mail ou nenhum) e pode ativar **mensagens discretas**, que não mencionam pré-natal nem gestação no aviso da tela.
- Linguagem acolhedora e inclusiva, com respeito ao nome social.

### Equipe da UBS (agente de saúde e enfermagem)
- **Painel de busca ativa** com um índice de atenção. O índice mostra quem contatar primeiro (quanto maior, mais prioridade) e não é critério clínico. A ficha mostra a conta: quais sinais somaram quantos pontos.
- **Rota do dia** do agente: quem visitar, por quê e o que levar ou oferecer. Funciona **sem internet** (zona rural): a página fica salva no celular e as visitas registradas offline são enviadas quando a conexão volta.
- **Encerrar o acompanhamento** (parto, perda, mudança ou rede privada): os lembretes param na hora e a pessoa sai das listas.
- Ficha da pessoa com dados autodeclarados e **benefícios e direitos para orientar**, explicando por que cada um aparece (Bolsa Família, salário-maternidade, estabilidade no emprego, transporte, lei do acompanhante, entre outros).
- Registro de cada contato feito na busca ativa.
- Página de **programas de apoio** com a base legal de cada um.
- O agente vê só o necessário para o contato. A enfermagem vê também a parte clínica.

### Puerpério (até 42 dias depois do parto)
- Quando a enfermagem registra o parto, a pessoa não sai do sistema: passa para o **puerpério**, e a **consulta do puerpério** é marcada sozinha a partir do 7º dia.
- O agente recebe a **visita domiciliar da primeira semana** na Rota do dia, com o que conferir: teste do pezinho, vacinas BCG e hepatite B na Caderneta da Criança, amamentação e sinais de alerta.
- A pessoa vê no app os cuidados depois do parto (primeira ida à unidade com o bebê, vacinas, amamentação, sinais de alerta), os documentos do bebê (DNV, certidão de nascimento, Caderneta da Criança, Cartão do SUS) e recebe os lembretes da consulta do puerpério.
- A gestão acompanha quantas pessoas no puerpério já tiveram visita e consulta.

### Gestão (secretarias de saúde)
- Somente **dados agregados**, sem nenhuma informação pessoal.
- Mapa do Brasil com o indicador do SINASC por estado e os estados do piloto em destaque.
- Faixa etária e raça/cor comparadas com a referência nacional.
- Motivos de faltas e reagendamentos por unidade, para a gestão agir na causa (ex.: transporte em uma unidade, horário em outra).
- Quem está **no ritmo das 7 consultas** para a semana de gestação.
- **Ações sugeridas** quando uma barreira domina numa unidade (ex.: transporte em Boa Vista).
- Taxas de resultado: reagendamentos que viraram consulta, recuperação após falta, contatos com sucesso, consultas confirmadas.
- Grupos com menos de 5 pessoas aparecem como "< 5", para não identificar ninguém.

### Lembretes automáticos
| Quando | O que faz |
|---|---|
| 7 dias antes | Pede a confirmação de presença |
| 3 dias antes | Lembra de novo quem ainda não confirmou |
| No dia | Horário, local e o que levar |
| Depois de uma falta | Convida a marcar de novo e oferece apoio |

Os lembretes saem por **e-mail** e **WhatsApp**, sem nenhuma ação da equipe.

**Sinal de alerta:** se a pessoa escrever no WhatsApp algo como "estou com sangramento" ou "muita dor", o assistente para o menu, orienta ligar para o **192** ou ir à maternidade na hora, lembra que não substitui um profissional de saúde e avisa a equipe, que vê um alerta no topo do painel. Se a pessoa pede ajuda ou atendimento ("preciso falar com um médico"), o assistente explica que não responde dúvidas de saúde, passa o contato da unidade (telefone, horário e endereço) e lembra dos sinais que pedem atendimento imediato. Mensagens que ele não entende recebem as opções disponíveis e o contato da unidade.

---

## O que funciona de verdade e o que é conceito

| Funciona de verdade | Simulado ou conceito |
|---|---|
| Os três perfis com login, regras de acesso e "Esqueci a senha" com código por e-mail | **WhatsApp:** simulador que usa só recursos da API oficial (texto, botões e telas de agendamento). A integração está preparada, mas não está ligada a um número oficial. |
| Lembretes automáticos por **e-mail** (API do Brevo), a cada 15 minutos | **Login gov.br:** o protótipo usa e-mail e senha de teste |
| Confirmação, reagendamento com motivo e busca ativa gravando no banco | **Integração com o Meu SUS Digital e o e-SUS APS:** mostrada como conceito na versão app |
| Indicadores da gestão calculados a partir do banco | **Não houve teste com usuárias reais** |
| Rota do dia com uso sem internet e envio quando a conexão volta | |

## Piloto: por que estes estados

Em cada região, o piloto começa pelo estado com a **maior proporção de nascidos vivos sem as 7 consultas** (SINASC 2025). No Norte, a região mais crítica, entram também o Amapá e o Acre, o 2º e o 3º piores estados do país:

| Região | Estado | Sem 7 consultas | Unidades do piloto |
|---|---|---|---|
| Norte | Roraima | 43,0% | UBS em Boa Vista e Polo Base indígena em Pacaraima |
| Norte | Amapá | 39,7% | UBS em Macapá |
| Norte | Acre | 37,9% | UBS em Rio Branco |
| Nordeste | Maranhão | 30,3% | UBS em São Luís |
| Sudeste | Espírito Santo | 22,4% | UBS em Vitória |
| Centro-Oeste | Goiás | 21,7% | UBS em Goiânia |
| Sul | Rio Grande do Sul | 15,2% | UBS em Porto Alegre |

Brasil: 20,0%. No Centro-Oeste, Goiás e o Distrito Federal estão praticamente empatados.

## Os dados

- **120 pessoas gestantes fictícias** em 8 unidades. A idade e a raça/cor de cada unidade foram calibradas pelo perfil real do estado no SINASC 2025.
- A base inclui adolescentes, pessoas indígenas (na cidade e em aldeias), pessoas trans e não binárias com nome social e famílias da zona rural sem celular, que são acompanhadas pelo agente de saúde.
- As datas são relativas ao dia de hoje. A base da demonstração é **restaurada automaticamente todo dia**, então as consultas nunca ficam velhas.
- Fonte dos dados públicos: SINASC, Ministério da Saúde (TabNet/DATASUS), dados de 2025, consultados em dezembro de 2026. Só foram usados números agregados por estado.
- Como o indicador foi calculado: nascidos vivos sem 7 ou mais consultas registradas, sobre o total de nascidos vivos (os registros com número de consultas ignorado entram como "sem 7 consultas"). Outras publicações podem trazer valores um pouco diferentes conforme o ano e o tratamento dos ignorados.

## Privacidade e segurança (LGPD)

- Cada perfil vê só o necessário. A gestão nunca vê dados pessoais.
- A equipe só abre fichas das pessoas da própria unidade.
- Cada acesso a uma ficha fica registrado.
- Senhas e chaves ficam fora do GitHub. As pastas de configuração, banco e tarefas agendadas são bloqueadas para acesso pelo navegador.
- Formulários protegidos contra envio por outros sites (CSRF) e consultas ao banco com parâmetros (contra SQL injection).
- Os links de confirmação dos e-mails são assinados e só confirmam com um clique de verdade.
- O código de "Esqueci a senha" vale 10 minutos, aceita 5 tentativas e tem limite de envios por hora e por dia.

---

## Como testar

Todas as contas usam a senha **`demo1234`** (contas de teste públicas, só com dados fictícios).

| Perfil | E-mail |
|---|---|
| Pessoa gestante | `joana@demo.com` ou `rafa@demo.com` |
| Enfermagem (Vitória/ES) | `enfermagem@demo.com` |
| Agente de saúde (Vitória/ES) | `agente@demo.com` |
| Enfermagem (Boa Vista/RR) | `enfermagem-boavista@demo.com` |
| Enfermagem (Polo Base indígena/RR) | `enfermagem-dsei@demo.com` |
| Enfermagem (São Luís/MA) | `enfermagem-saoluis@demo.com` |
| Enfermagem (Macapá/AP) | `enfermagem-macapa@demo.com` |
| Enfermagem (Rio Branco/AC) | `enfermagem-riobranco@demo.com` |
| Depois do parto (puerpério) | `fernanda.oliveira@demo.com` |
| Gestão | `gestao@demo.com` |

Um roteiro curto:
1. Abra a **versão app**, escolha uma pessoa, confirme a consulta ou reagende informando um motivo.
2. Entre como **enfermagem** e veja a mudança no painel de busca ativa e na ficha.
3. Abra a **demonstração do WhatsApp**, receba um lembrete e responda pelos botões. Experimente também escrever "estou com sangramento".
4. Entre como **gestão** e veja os indicadores, o mapa e os motivos por unidade.

---

## Tecnologias

- **PHP 8** e **MySQL** (PDO), sem framework
- **HTML, CSS e JavaScript** puros, com layout responsivo
- Gráficos e mapa em **SVG** gerados no servidor
- **Brevo** (API HTTP) para o envio de e-mails
- **Tarefas agendadas (cron)** na HostGator: lembretes a cada 15 minutos e restauração diária da demonstração
- Hospedagem **HostGator** (cPanel) e código no **GitHub**
- Dados públicos do **SINASC** (TabNet/DATASUS)
- Desenvolvido com apoio de IA (Claude)

### Estrutura
```
index.php, login.php        página inicial e entrada
gestante/                   telas da pessoa gestante
equipe/                     painel de busca ativa, ficha e programas de apoio
gestao/                     indicadores e lembretes automáticos
demo/                       versão app e simulador de WhatsApp
includes/                   regras do sistema (consultas, lembretes, índice, benefícios, gráficos)
cron/                       lembretes (a cada 15 min) e restauração diária
database/schema.sql         estrutura do banco e base de demonstração
config/*.example.php        modelos de configuração (os arquivos reais não vão para o GitHub)
```

### Instalar em outra hospedagem
1. Crie um banco MySQL e importe `database/schema.sql`.
2. Copie `config/db.example.php` para `config/db.php` e preencha os dados do banco.
3. Copie `config/email.example.php` para `config/email.php` e coloque a chave de API do Brevo e o remetente verificado.
4. No cPanel, crie as tarefas agendadas:
   ```
   */15 * * * *  php /caminho/do/site/cron/lembretes.php
   7 3 * * *     php /caminho/do/site/cron/restaurar.php
   ```

---

## Próximos passos

- **Continuidade com a Caderneta da Criança:** ligar o fim do puerpério ao acompanhamento do bebê, que já existe no Meu SUS Digital.
- **Segurança de produção:** limite de tentativas de login e senha própria para cada pessoa.
- **Endereço próprio** (domínio) para o site.

## Créditos e licenças

- Desenho do mapa do Brasil: [@svg-maps/brazil](https://github.com/VictorCazanave/svg-maps), licença CC BY 4.0.
- Fonte Lexend, licença SIL Open Font License (`assets/fonts/OFL.txt`).
- Dados: SINASC, Ministério da Saúde.

Feito por **Sarah Ogbonna** para o Hackathon Tech Girls.
