<?php
// Gráficos simples em SVG, gerados no servidor (sem biblioteca externa).
// Cores: um só tom de azul para quantidade; rampa sequencial azul para mapa e mapa de calor.
// Passar o mouse (ou tocar) em uma barra, célula ou estado mostra o valor (atributo data-dica).

const RAMPA_AZUL = ['#cce3fd', '#9dc8f7', '#6aabf1', '#338ced', '#2370cd', '#1757ac', '#0e3d7e'];

function cor_sequencial(float $v, float $max): string {
    if ($max <= 0 || $v <= 0) return '#eef2f6';
    $i = (int) min(count(RAMPA_AZUL) - 1, floor(($v / $max) * (count(RAMPA_AZUL) - 1) + 0.0001));
    return RAMPA_AZUL[$i];
}
function texto_sobre(string $cor): string {
    return in_array($cor, ['#cce3fd', '#9dc8f7', '#6aabf1', '#eef2f6'], true) ? '#1c2b3a' : '#ffffff';
}

// Colunas verticais. $dados = [rótulo => valor]. $destaque = rótulos pintados com a cor de destaque.
function grafico_colunas(array $dados, string $titulo_acessivel, string $unidade = 'pessoas', array $destaque = []): string {
    $l = 560; $a = 220; $m = ['t' => 22, 'd' => 8, 'b' => 34, 'e' => 8];
    $n = max(1, count($dados)); $max = max(1, max($dados ?: [1]));
    $passo = ($l - $m['e'] - $m['d']) / $n; $larg = min(56, $passo - 10);
    $alt_util = $a - $m['t'] - $m['b'];
    $svg = '<svg class="grafico" viewBox="0 0 ' . $l . ' ' . $a . '" role="img" aria-label="' . e($titulo_acessivel) . '">';
    $svg .= '<line x1="' . $m['e'] . '" x2="' . ($l - $m['d']) . '" y1="' . ($a - $m['b']) . '" y2="' . ($a - $m['b']) . '" class="eixo"/>';
    $i = 0;
    foreach ($dados as $rot => $v) {
        $h = $v > 0 ? max(4, $alt_util * $v / $max) : 0;
        $x = $m['e'] + $i * $passo + ($passo - $larg) / 2; $y = $a - $m['b'] - $h;
        $cls = in_array($rot, $destaque, true) ? 'barra destaque' : 'barra';
        $dica = e("$rot: $v $unidade");
        // área de toque maior que a barra
        $svg .= '<g data-dica="' . $dica . '" tabindex="0"><rect x="' . ($m['e'] + $i * $passo) . '" y="' . $m['t'] . '" width="' . $passo . '" height="' . $alt_util . '" fill="transparent"/>';
        if ($h > 0) $svg .= '<path class="' . $cls . '" d="M' . $x . ',' . ($a - $m['b']) . 'V' . ($y + 4) . 'q0,-4 4,-4h' . ($larg - 8) . 'q4,0 4,4V' . ($a - $m['b']) . 'Z"/>';
        $svg .= '<text x="' . ($x + $larg / 2) . '" y="' . ($y - 6) . '" class="valor" text-anchor="middle">' . $v . '</text>';
        $svg .= '<text x="' . ($x + $larg / 2) . '" y="' . ($a - $m['b'] + 20) . '" class="rotulo-eixo" text-anchor="middle">' . e($rot) . '</text></g>';
        $i++;
    }
    return $svg . '</svg>';
}

// Barras horizontais ordenadas. $dados = [rótulo => valor]
function grafico_barras(array $dados, string $unidade = 'pessoas'): string {
    arsort($dados);
    $max = max(1, max($dados ?: [1]));
    $h = '<ul class="barras">';
    foreach ($dados as $rot => $v) {
        $h .= '<li data-dica="' . e("$rot: $v $unidade") . '" tabindex="0"><span>' . e($rot) . '</span>'
            . '<span class="trilho"><span style="width:' . round(100 * $v / $max, 1) . '%"></span></span><strong class="num">' . $v . '</strong></li>';
    }
    return $h . '</ul>';
}

// Mapa de calor em tabela: $linhas = [linha => [coluna => valor]]
function mapa_calor(array $linhas, array $colunas, string $rotulo_linha): string {
    $max = 0;
    foreach ($linhas as $vals) foreach ($vals as $v) $max = max($max, $v);
    $h = '<div class="tabela-rolagem"><table class="calor"><thead><tr><th>' . e($rotulo_linha) . '</th>';
    foreach ($colunas as $c) $h .= '<th class="num">' . e($c) . '</th>';
    $h .= '<th class="num">Total</th></tr></thead><tbody>';
    foreach ($linhas as $nome => $vals) {
        $h .= '<tr><td>' . e($nome) . '</td>';
        foreach ($colunas as $chave => $c) {
            $v = (int) ($vals[$chave] ?? 0); $cor = cor_sequencial($v, $max);
            $h .= '<td class="num celula" style="background:' . $cor . ';color:' . texto_sobre($cor) . '" data-dica="' . e("$nome · $c: $v") . '">' . ($v ?: '') . '</td>';
        }
        $h .= '<td class="num"><strong>' . array_sum($vals) . '</strong></td></tr>';
    }
    return $h . '</tbody></table></div>';
}

// Mapa do Brasil por estado. $valores = ['SP' => n, ...]; $dicas = ['SP' => 'texto'];
// $destaque = estados com contorno escuro e um ponto (ex.: onde está o piloto). $min puxa a escala de cor.
// Desenho dos estados: @svg-maps/brazil (licença CC BY 4.0).
function mapa_brasil(array $valores, array $dicas = [], array $destaque = [], float $min = 0): string {
    static $mapa = null;
    $mapa ??= json_decode(file_get_contents(__DIR__ . '/mapa_brasil.json'), true);
    $max = max(1, max($valores ?: [1]));
    $svg = '<svg class="mapa" viewBox="' . $mapa['viewBox'] . '" role="img" aria-label="Mapa do Brasil por estado">';
    $contornos = '';
    foreach ($mapa['ufs'] as $uf) {
        $v = $valores[$uf['id']] ?? 0;
        $cor = $v ? cor_sequencial($v - $min, $max - $min) : '#e6ebf1';
        $dica = $dicas[$uf['id']] ?? ($v ? "{$uf['nome']}: $v" : "{$uf['nome']}: sem dado");
        $svg .= '<path d="' . $uf['path'] . '" fill="' . $cor . '" class="uf ativa" data-dica="' . e($dica) . '" tabindex="0"/>';
        if (in_array($uf['id'], $destaque, true)) {
            // contorno por cima de todos os estados, sem capturar o mouse
            $contornos .= '<path d="' . $uf['path'] . '" class="uf-destaque"/>';
        }
    }
    return $svg . $contornos . '</svg>';
}

// Legenda de escala sequencial (do menor para o maior)
function legenda_escala(float $min, float $max, string $sufixo = '%'): string {
    $h = '<div class="legenda-escala"><span>' . round($min) . $sufixo . '</span><span class="rampa">';
    foreach (RAMPA_AZUL as $c) $h .= '<i style="background:' . $c . '"></i>';
    return $h . '</span><span>' . round($max) . $sufixo . '</span></div>';
}

// Dica flutuante compartilhada por todos os gráficos da página
function script_dicas(): string {
    return <<<'JS'
<div id="dica" class="dica" role="status" hidden></div>
<script>
(function () {
  var dica = document.getElementById('dica');
  function mostrar(el, x, y) { dica.textContent = el.getAttribute('data-dica'); dica.hidden = false;
    dica.style.left = Math.min(x + 14, window.innerWidth - dica.offsetWidth - 8) + 'px'; dica.style.top = (y + 14) + 'px'; }
  document.addEventListener('mousemove', function (ev) {
    var el = ev.target.closest('[data-dica]');
    if (el) mostrar(el, ev.clientX, ev.clientY); else dica.hidden = true;
  });
  document.addEventListener('focusin', function (ev) {
    var el = ev.target.closest('[data-dica]');
    if (el) { var r = el.getBoundingClientRect(); mostrar(el, r.left + r.width / 2, r.top + r.height / 2); }
  });
  document.addEventListener('focusout', function () { dica.hidden = true; });
})();
</script>
JS;
}
