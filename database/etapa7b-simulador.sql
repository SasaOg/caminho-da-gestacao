-- WhatsApp simulado: botões e telas (Flows) nas mensagens. Rodar uma vez (não apaga nada).
ALTER TABLE mensagens_whatsapp ADD COLUMN botoes TEXT NULL AFTER origem;
DELETE FROM mensagens_whatsapp;
DELETE FROM conversas_whatsapp;
DELETE FROM lembretes WHERE canal = 'whatsapp';
DELETE FROM configuracoes WHERE chave = 'ultimo_erro_whatsapp';
