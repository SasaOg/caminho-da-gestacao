<?php
require __DIR__ . '/includes/auth.php';

$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $erro = 'Sua sessão expirou. Tente de novo.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $senha = $_POST['senha'] ?? '';
        $st = $pdo->prepare('SELECT id, nome, nome_social, email, senha_hash, perfil, unidade_id, microarea FROM usuarios WHERE email = ?');
        $st->execute([$email]);
        $usuario = $st->fetch();

        if ($usuario && password_verify($senha, $usuario['senha_hash'])) {
            session_regenerate_id(true);
            unset($usuario['senha_hash']);
            $_SESSION['usuario'] = $usuario;
            registrar_acesso($pdo, (int) $usuario['id'], null, 'login');
            header('Location: ' . pagina_inicial($usuario['perfil']));
            exit;
        }
        $erro = 'E-mail ou senha incorretos.';
    }
}

$titulo = 'Entrar';
require __DIR__ . '/includes/header.php';
?>
<div class="cartao formulario">
  <h1>Entrar</h1>
  <p class="subtitulo">Pessoa gestante ou equipe de saúde.</p>

  <?php if ($erro): ?><p class="erro"><?= e($erro) ?></p><?php endif; ?>

  <form method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    <label for="email">E-mail</label>
    <input type="email" id="email" name="email" required autocomplete="username"
           value="<?= e($_POST['email'] ?? '') ?>">
    <label for="senha">Senha</label>
    <input type="password" id="senha" name="senha" required autocomplete="current-password">
    <button class="botao largo" type="submit">Entrar</button>
  </form>

  <p class="aviso" style="margin-top:16px">Em produção, o acesso seria pelo gov.br.</p>

  <details class="contas-teste">
    <summary>Contas de teste (protótipo)</summary>
    <p>Senha de todas: <code>demo1234</code></p>
    <ul>
      <li>Pessoa gestante: <code>joana@demo.com</code> ou <code>rafa@demo.com</code></li>
      <li>Agente comunitário (São Paulo): <code>agente@demo.com</code></li>
      <li>Enfermagem (São Paulo): <code>enfermagem@demo.com</code></li>
      <li>Agentes Indígenas de Saúde (DSEI): <code>ais@demo.com</code>, <code>ais2@demo.com</code>, <code>ais3@demo.com</code></li>
      <li>Enfermagem em outras unidades: <code>enfermagem-dsei@demo.com</code>, <code>enfermagem-belem@demo.com</code>,
          <code>enfermagem-recife@demo.com</code>, <code>enfermagem-goiania@demo.com</code>, <code>enfermagem-poa@demo.com</code></li>
      <li>Gestão: <code>gestao@demo.com</code></li>
    </ul>
  </details>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
