<?php
// Esqueci a senha: envia um código de verificação por e-mail e, com o código certo, libera a entrada.
// Contas de teste (@demo.com) não têm caixa de entrada: a pessoa informa um e-mail dela para receber o código.
// Na demonstração, a senha das contas de teste não muda (continua demo1234 para todo mundo conseguir testar).
require __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/lembretes.php';   // enviar_brevo, brevo_configurado

const CODIGO_MINUTOS   = 10;   // validade do código
const CODIGO_TENTATIVAS = 5;   // tentativas por código
const LIMITE_DESTINO_HORA = 3; // códigos por e-mail de destino, por hora
const LIMITE_IP_HORA      = 5; // códigos por endereço de rede, por hora
const LIMITE_DIA          = 40;// códigos no total, por dia (protege a cota do Brevo)

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS codigos_senha (
       id INT AUTO_INCREMENT PRIMARY KEY,
       usuario_id INT NULL,
       email_destino VARCHAR(190) NOT NULL,
       codigo_hash VARCHAR(255) NOT NULL,
       ip VARCHAR(45) NOT NULL,
       criado_em DATETIME NOT NULL,
       expira_em DATETIME NOT NULL,
       tentativas INT NOT NULL DEFAULT 0,
       usado TINYINT NOT NULL DEFAULT 0
     ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);

function email_codigo_html(string $codigo): string {
    $x = fn($t) => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
    return '<!DOCTYPE html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
     . '<body style="margin:0;padding:0;background:#f3eff8">'
     . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3eff8"><tr><td align="center" style="padding:28px 12px">'
     . '<table role="presentation" width="520" cellpadding="0" cellspacing="0" style="width:100%;max-width:520px;background:#ffffff;border-radius:14px;overflow:hidden;font-family:Arial,Helvetica,sans-serif;color:#231c2e">'
     . '<tr><td align="center" style="background:#3b2560;padding:26px 24px"><div style="font-size:26px;font-weight:bold;color:#ffffff">Caminho da Gestação</div>'
     . '<div style="font-size:14px;color:#d8c9ec;margin-top:6px">Acompanhamento do pré-natal</div></td></tr>'
     . '<tr><td style="padding:32px 36px 8px"><h1 style="font-size:22px;margin:0 0 12px;color:#3b2560">Seu código de verificação</h1>'
     . '<p style="font-size:16px;line-height:1.6;margin:0 0 20px">Use este código para entrar. Ele vale por ' . CODIGO_MINUTOS . ' minutos.</p></td></tr>'
     . '<tr><td align="center" style="padding:0 36px 24px"><div style="display:inline-block;background:#efe9f6;border-radius:10px;padding:16px 28px;'
     . 'font-size:34px;font-weight:bold;letter-spacing:8px;color:#3b2560">' . $x($codigo) . '</div></td></tr>'
     . '<tr><td style="padding:0 36px 28px;font-size:14px;line-height:1.6;color:#665c75">Se você não pediu este código, é só ignorar este e-mail.</td></tr>'
     . '<tr><td align="center" style="padding:18px 36px 24px;font-size:12px;line-height:1.6;color:#958aa3;border-top:1px solid #e8e1f0">'
     . 'Mensagem automática de um protótipo com dados fictícios (Hackathon Tech Girls).</td></tr>'
     . '</table></td></tr></table></body></html>';
}

$etapa = $_GET['etapa'] ?? 'pedir';
$erro = '';
$ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $erro = 'A página ficou aberta muito tempo. Tente de novo.';
    } elseif (($_POST['acao'] ?? '') === 'pedir') {
        $etapa = 'pedir';
        $conta = mb_strtolower(trim((string) ($_POST['conta'] ?? '')));
        $destino = mb_strtolower(trim((string) ($_POST['destino'] ?? '')));
        $e_teste = substr($conta, -9) === '@demo.com';
        if (!$destino && !$e_teste) $destino = $conta;

        $conta_hora = fn(string $col, string $val) => (int) $pdo->query(
            "SELECT COUNT(*) FROM codigos_senha WHERE $col = " . $pdo->quote($val) . " AND criado_em > NOW() - INTERVAL 1 HOUR")->fetchColumn();

        if (!filter_var($conta, FILTER_VALIDATE_EMAIL)) {
            $erro = 'Digite o e-mail da conta.';
        } elseif ($e_teste && !$destino) {
            $erro = 'Contas de teste não têm caixa de entrada. Informe um e-mail seu para receber o código.';
        } elseif (!filter_var($destino, FILTER_VALIDATE_EMAIL) || substr($destino, -9) === '@demo.com') {
            $erro = 'Digite um e-mail válido para receber o código.';
        } elseif (!empty($_SESSION['codigo_enviado_em']) && time() - $_SESSION['codigo_enviado_em'] < 60) {
            $erro = 'Espere um minuto antes de pedir outro código.';
        } elseif ($conta_hora('email_destino', $destino) >= LIMITE_DESTINO_HORA || $conta_hora('ip', $ip) >= LIMITE_IP_HORA
                  || (int) $pdo->query('SELECT COUNT(*) FROM codigos_senha WHERE criado_em > NOW() - INTERVAL 1 DAY')->fetchColumn() >= LIMITE_DIA) {
            $erro = 'Muitos códigos pedidos. Tente de novo mais tarde.';
        } elseif (!brevo_configurado()) {
            $erro = 'O envio de e-mail não está disponível agora. Entre com a senha das contas de teste.';
        } else {
            $st = $pdo->prepare('SELECT id FROM usuarios WHERE email = ?');
            $st->execute([$conta]);
            $usuario_id = $st->fetchColumn() ?: null;
            // Por segurança, a resposta é a mesma exista ou não a conta (não revela quais e-mails têm cadastro)
            if ($usuario_id) {
                $codigo = (string) random_int(100000, 999999);
                $pdo->prepare('INSERT INTO codigos_senha (usuario_id, email_destino, codigo_hash, ip, criado_em, expira_em) VALUES (?, ?, ?, ?, NOW(), NOW() + INTERVAL ' . CODIGO_MINUTOS . ' MINUTE)')
                    ->execute([$usuario_id, $destino, password_hash($codigo, PASSWORD_DEFAULT), $ip]);
                $_SESSION['recuperacao'] = (int) $pdo->lastInsertId();
                enviar_brevo($destino, 'Seu código de verificação: Caminho da Gestação', email_codigo_html($codigo));
            } else {
                $pdo->prepare('INSERT INTO codigos_senha (usuario_id, email_destino, codigo_hash, ip, criado_em, expira_em, usado) VALUES (NULL, ?, ?, ?, NOW(), NOW(), 1)')
                    ->execute([$destino, '', $ip]);
                $_SESSION['recuperacao'] = 0;
            }
            $_SESSION['codigo_enviado_em'] = time();
            $_SESSION['codigo_destino'] = $destino;
            header('Location: esqueci.php?etapa=codigo');
            exit;
        }
    } elseif (($_POST['acao'] ?? '') === 'codigo') {
        $etapa = 'codigo';
        $digitado = preg_replace('/\D/', '', (string) ($_POST['codigo'] ?? ''));
        $st = $pdo->prepare('SELECT * FROM codigos_senha WHERE id = ?');
        $st->execute([(int) ($_SESSION['recuperacao'] ?? 0)]);
        $c = $st->fetch();
        if (!$c || $c['usado'] || $c['expira_em'] < date('Y-m-d H:i:s')) {
            $erro = 'Este código não vale mais. Peça um novo.';
        } elseif ($c['tentativas'] >= CODIGO_TENTATIVAS) {
            $erro = 'Muitas tentativas com este código. Peça um novo.';
        } elseif (!password_verify($digitado, $c['codigo_hash'])) {
            $pdo->prepare('UPDATE codigos_senha SET tentativas = tentativas + 1 WHERE id = ?')->execute([$c['id']]);
            $erro = 'Código incorreto. Confira o e-mail e tente de novo.';
        } else {
            $pdo->prepare('UPDATE codigos_senha SET usado = 1 WHERE id = ?')->execute([$c['id']]);
            $st = $pdo->prepare('SELECT id, nome, nome_social, email, perfil, unidade_id, microarea FROM usuarios WHERE id = ?');
            $st->execute([$c['usuario_id']]);
            $usuario = $st->fetch();
            if ($usuario) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = $usuario;
                unset($_SESSION['recuperacao'], $_SESSION['codigo_destino']);
                registrar_acesso($pdo, (int) $usuario['id'], null, 'entrou com código de verificação');
                header('Location: esqueci.php?etapa=pronto');
                exit;
            }
            $erro = 'Não foi possível entrar. Peça um novo código.';
        }
    }
}

$u = usuario_logado();
if ($etapa === 'pronto' && !$u) $etapa = 'pedir';
if ($etapa === 'codigo' && !isset($_SESSION['recuperacao'])) $etapa = 'pedir';

$titulo = 'Esqueci a senha';
require __DIR__ . '/includes/header.php';
?>
<div class="cartao formulario" style="max-width:480px">
<?php if ($etapa === 'pronto'): ?>
  <h1>Pronto, você entrou</h1>
  <p class="sucesso">Código confirmado.</p>
  <p>Em uso real, aqui você criaria uma nova senha. Na demonstração, as contas de teste continuam com a senha
     <code>demo1234</code>, para que todas as pessoas consigam testar.</p>
  <a class="botao largo" href="<?= e(pagina_inicial($u['perfil'])) ?>">Continuar</a>

<?php elseif ($etapa === 'codigo'): ?>
  <h1>Digite o código</h1>
  <p class="subtitulo">Se o e-mail for de uma conta, enviamos um código de 6 números para
     <strong><?= e(mascarar_email($_SESSION['codigo_destino'] ?? '')) ?></strong>. Ele vale por <?= CODIGO_MINUTOS ?> minutos.</p>
  <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
  <form method="post" action="esqueci.php?etapa=codigo">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="acao" value="codigo">
    <label for="codigo">Código de verificação</label>
    <input type="text" id="codigo" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="6" pattern="\d{6}" required class="campo-codigo">
    <button class="botao largo" type="submit">Confirmar</button>
  </form>
  <p style="margin-top:14px">Não chegou? Confira a caixa de spam ou <a href="esqueci.php">peça um novo código</a>.</p>

<?php else: ?>
  <h1>Esqueci a senha</h1>
  <p class="subtitulo">Enviamos um código de verificação por e-mail para você entrar.</p>
  <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>
  <form method="post" action="esqueci.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="acao" value="pedir">
    <label for="conta">E-mail da conta</label>
    <input type="email" id="conta" name="conta" required autocomplete="username" value="<?= e($_POST['conta'] ?? '') ?>" placeholder="ex.: joana@demo.com">
    <label for="destino">Enviar o código para</label>
    <input type="email" id="destino" name="destino" autocomplete="email" value="<?= e($_POST['destino'] ?? '') ?>" placeholder="seu e-mail">
    <p class="rotulo" style="margin-top:4px">As contas de teste (@demo.com) não têm caixa de entrada. Informe um e-mail seu para receber o código.
       Ele serve só para este envio e é apagado em até um dia.</p>
    <button class="botao largo" type="submit">Enviar código</button>
  </form>
  <p style="margin-top:14px"><a href="login.php">Voltar para Entrar</a></p>
<?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
