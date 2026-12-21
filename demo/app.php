<?php
// Conceito público: como o Caminho da Gestação entraria como módulo do aplicativo que a pessoa já usa
require __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/lembretes.php';

$gid = (int) ($_GET['g'] ?? 1);
if (!gestante_para_bot($pdo, $gid)) $gid = 1;

// Mesmos casos sugeridos na demonstração do WhatsApp
$sugeridas = [1 => 'Faltou à consulta', 3 => 'Adolescente, consulta sem confirmação', 4 => 'Homem trans, nome social', 15 => 'Consulta sem confirmação', 6 => 'Dificuldade de transporte', 31 => 'Indígena, aldeia, recuperada após falta'];
$st = $pdo->query('SELECT g.id, us.nome, us.nome_social FROM gestantes g JOIN usuarios us ON us.id = g.usuario_id WHERE g.id IN (' . implode(',', array_keys($sugeridas)) . ')');
$pessoas = [];
foreach ($st as $p) $pessoas[(int) $p['id']] = $p['nome_social'] ?: $p['nome'];

$titulo = 'No celular';
$base = '../';
require __DIR__ . '/../includes/header.php';
?>
<div class="app-conceito">
  <div class="app-texto">
    <h1>Um módulo dentro do app que a pessoa já usa</h1>
    <p class="hero-lead">Em vez de mais um aplicativo para instalar, o Caminho da Gestação entra como um módulo do Meu SUS Digital, ao lado da Caderneta da Gestante.</p>
    <ol class="app-passos">
      <li>A pessoa abre o Meu SUS Digital e entra com a conta gov.br.</li>
      <li>O aviso da próxima consulta aparece logo no início, e o módulo fica em Serviços.</li>
      <li>Ela confirma, reagenda e acompanha o próprio caminho, com os mesmos dados do e-SUS APS.</li>
      <li>A equipe da unidade vê tudo no painel, e a gestão, só os números agregados.</li>
    </ol>

    <form method="get" class="app-escolha">
      <label for="g">Ver como</label>
      <select id="g" name="g" onchange="this.form.submit()">
        <?php foreach ($sugeridas as $id => $caso): if (isset($pessoas[$id])): ?>
          <option value="<?= $id ?>" <?= $id === $gid ? 'selected' : '' ?>><?= e($pessoas[$id]) ?> · <?= e($caso) ?></option>
        <?php endif; endforeach; ?>
      </select>
      <noscript><button class="botao pequeno" type="submit">Ver</button></noscript>
    </form>
    <p class="rotulo">Toque na tela do celular ao lado. O que você fizer ali atualiza o sistema, como aconteceria de verdade.</p>
    <p><a href="celular.php?g=<?= $gid ?>">Abrir só a tela do celular</a> · <a href="index.php">Demonstração do WhatsApp</a></p>

    <p class="info">Conceito ilustrativo de integração. Não é o aplicativo oficial: o visual e as telas são deste protótipo.</p>
  </div>

  <div class="cel-moldura">
    <iframe src="celular.php?g=<?= $gid ?>" title="Tela do celular com o módulo Caminho da Gestação"></iframe>
  </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
