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
<div class="entrar">
  <div class="cartao formulario">
    <h1>Entrar</h1>
    <p class="subtitulo">Para pessoas gestantes e equipes de saúde.</p>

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
    <p class="esqueci"><a href="esqueci.php">Esqueci a senha</a></p>

    <p class="info" style="margin-top:16px">Em produção, o acesso seria pela conta gov.br.</p>

    <details class="contas-teste">
      <summary>Contas de teste do protótipo</summary>
      <p>Senha de todas: <code>demo1234</code></p>
      <ul>
        <li>Pessoa gestante: <code>joana@demo.com</code> ou <code>rafa@demo.com</code> (Rafael Costa)</li>
        <li>Depois do parto (puerpério): <code>fernanda.oliveira@demo.com</code></li>
        <li>Vitória (ES): <code>enfermagem@demo.com</code>, <code>agente@demo.com</code></li>
        <li>Roraima: <code>enfermagem-boavista@demo.com</code>, <code>agente-boavista@demo.com</code> (Boa Vista) e
            <code>enfermagem-dsei@demo.com</code>, <code>ais@demo.com</code>, <code>ais2@demo.com</code>, <code>ais3@demo.com</code> (aldeias)</li>
        <li>Amapá e Acre: <code>enfermagem-macapa@demo.com</code>, <code>enfermagem-riobranco@demo.com</code></li>
        <li>Outras unidades: <code>enfermagem-saoluis@demo.com</code>, <code>enfermagem-goiania@demo.com</code>, <code>enfermagem-poa@demo.com</code></li>
        <li>Gestão: <code>gestao@demo.com</code></li>
      </ul>
    </details>
  </div>

  <aside class="quem-usa" aria-label="Quem usa o Caminho da Gestação">
    <h2>Quem usa</h2>
    <div class="perfil-uso">
      <?= icone_estagio(1, 44) ?>
      <div><h3>Pessoa gestante</h3><p>Recebe lembretes no WhatsApp e no e-mail, confirma a consulta com um toque e reagenda sem enfrentar fila, com informação sobre os apoios que existem.</p></div>
    </div>
    <div class="perfil-uso">
      <?= icone_estagio(2, 44) ?>
      <div><h3>Equipe de saúde</h3><p>Vê quem precisa de contato primeiro, registra a busca ativa e sabe quais benefícios e direitos orientar para cada pessoa.</p></div>
    </div>
    <div class="perfil-uso">
      <?= icone_estagio(3, 44) ?>
      <div><h3>Gestão</h3><p>Acompanha indicadores por região, estado e unidade, sem acesso a dados pessoais.</p></div>
    </div>
  </aside>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
