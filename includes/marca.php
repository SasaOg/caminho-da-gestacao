<?php
// Identidade visual: o broto (logo) e o caminho da semente à planta, um estágio por trimestre.

const COR_BROTO = '#2f7a4f';
const COR_BROTO_CLARO = '#5fae7d';
const COR_SEMENTE = '#5a3d8a';

// Logo: semente roxa com um broto de duas folhas
function logo_svg(int $tam = 36): string {
    return '<svg width="' . $tam . '" height="' . $tam . '" viewBox="0 0 40 40" aria-hidden="true" focusable="false">'
        . '<rect width="40" height="40" rx="11" fill="#fff"/>'
        . '<ellipse cx="20" cy="31" rx="7.5" ry="4.2" fill="' . COR_SEMENTE . '"/>'
        . '<path d="M20 28.5V16" stroke="' . COR_BROTO . '" stroke-width="2.6" stroke-linecap="round"/>'
        . '<path d="M20 21.5C13.5 21.5 9.5 17 9.5 11.5C15.5 11.5 20 14.8 20 21.5Z" fill="' . COR_BROTO . '"/>'
        . '<path d="M20 17.5C20.6 11.6 25 7.6 31 8C31.2 14 26.6 18 20 17.5Z" fill="' . COR_BROTO_CLARO . '"/>'
        . '</svg>';
}

// Ícone de cada trimestre: 1 semente, 2 broto, 3 planta
function icone_estagio(int $n, int $tam = 40): string {
    $solo = '<path d="M6 34.5Q20 30.5 34 34.5" stroke="#cbbfdc" stroke-width="2" fill="none" stroke-linecap="round"/>';
    $semente = '<ellipse cx="20" cy="31" rx="6" ry="3.6" fill="' . COR_SEMENTE . '"/>';
    $desenho = match ($n) {
        1 => $semente . '<path d="M20 28.5Q20.5 25 23 23.5" stroke="' . COR_BROTO . '" stroke-width="2.2" fill="none" stroke-linecap="round"/>',
        2 => $semente . '<path d="M20 29V17" stroke="' . COR_BROTO . '" stroke-width="2.4" stroke-linecap="round"/>'
            . '<path d="M20 22C14.5 22 11 18.4 11 13.6C16.2 13.6 20 16.4 20 22Z" fill="' . COR_BROTO . '"/>'
            . '<path d="M20 18.5C20.5 13.5 24.3 10 29.4 10.4C29.6 15.5 25.6 19 20 18.5Z" fill="' . COR_BROTO_CLARO . '"/>',
        3 => $semente . '<path d="M20 29V7" stroke="' . COR_BROTO . '" stroke-width="2.4" stroke-linecap="round"/>'
            . '<path d="M20 25C14.8 25 11.5 21.8 11.5 17.4C16.4 17.4 20 20 20 25Z" fill="' . COR_BROTO . '"/>'
            . '<path d="M20 20.5C20.4 16 23.8 12.8 28.4 13.1C28.6 17.8 25 20.9 20 20.5Z" fill="' . COR_BROTO_CLARO . '"/>'
            . '<path d="M20 13.5C15.8 13.3 13.2 10.4 13.4 6.6C17.6 6.8 20.2 9.4 20 13.5Z" fill="' . COR_BROTO_CLARO . '"/>'
            . '<circle cx="20" cy="6" r="3.2" fill="#f2b8c6"/><circle cx="20" cy="6" r="1.3" fill="#e58aa1"/>',
        default => $semente . '<path d="M20 29V7" stroke="' . COR_BROTO . '" stroke-width="2.4" stroke-linecap="round"/>'
            . '<path d="M20 25C14.8 25 11.5 21.8 11.5 17.4C16.4 17.4 20 20 20 25Z" fill="' . COR_BROTO . '"/>'
            . '<path d="M20 20.5C20.4 16 23.8 12.8 28.4 13.1C28.6 17.8 25 20.9 20 20.5Z" fill="' . COR_BROTO_CLARO . '"/>'
            . '<path d="M20 13.5C15.8 13.3 13.2 10.4 13.4 6.6C17.6 6.8 20.2 9.4 20 13.5Z" fill="' . COR_BROTO_CLARO . '"/>'
            . '<circle cx="20" cy="6" r="3.2" fill="#f2b8c6"/><circle cx="20" cy="6" r="1.3" fill="#e58aa1"/>'
            . '<ellipse cx="31" cy="32" rx="3.6" ry="2.2" fill="' . COR_SEMENTE . '"/>'
            . '<path d="M31 30.5V25.5" stroke="' . COR_BROTO . '" stroke-width="1.8" stroke-linecap="round"/>'
            . '<path d="M31 27.5C28.2 27.5 26.6 25.8 26.6 23.4C29.2 23.4 31 24.8 31 27.5Z" fill="' . COR_BROTO . '"/>'
            . '<path d="M31 26.2C31.2 23.8 33 22.2 35.4 22.4C35.5 24.8 33.6 26.4 31 26.2Z" fill="' . COR_BROTO_CLARO . '"/>',
    };
    return '<svg width="' . $tam . '" height="' . $tam . '" viewBox="0 0 40 40" aria-hidden="true" focusable="false">' . $solo . $desenho . '</svg>';
}

// Ilustração da página inicial: o caminho pontilhado que sobe da semente à planta
function ilustracao_caminho(): string {
    $paradas = [[90, 300, 1, '1º trimestre', 'até 13 semanas'], [250, 205, 2, '2º trimestre', '14 a 27 semanas'], [410, 110, 3, '3º trimestre', '28 semanas até o parto']];
    $svg = '<svg class="ilustracao" viewBox="0 0 500 400" role="img" aria-label="Um caminho pontilhado sobe de uma semente, no primeiro trimestre, até uma planta com flor, no terceiro">';
    $svg .= '<ellipse cx="250" cy="372" rx="240" ry="22" fill="#e3efe7"/>';
    $svg .= '<path d="M30 365C60 350 75 330 90 300S170 250 250 205S360 150 410 110S462 62 478 36" fill="none" stroke="#b9a3d8" stroke-width="4" stroke-linecap="round" stroke-dasharray="0.1 14"/>';
    foreach ($paradas as [$x, $y, $n, $rot, $sub]) {
        $svg .= '<circle cx="' . $x . '" cy="' . $y . '" r="50" fill="#fff" stroke="#e2d6f0" stroke-width="2"/>';
        $svg .= '<g transform="translate(' . ($x - 42) . ' ' . ($y - 46) . ') scale(2.1)">' . preg_replace('/^<svg[^>]*>|<\/svg>$/', '', icone_estagio($n)) . '</g>';
        $tx = $n === 3 ? $x - 62 : $x + 62; $anchor = $n === 3 ? 'end' : 'start';
        $ty = $n === 3 ? $y + 6 : $y + 2;
        $svg .= '<text x="' . $tx . '" y="' . $ty . '" text-anchor="' . $anchor . '" class="ilu-rot">' . $rot . '</text>';
        $svg .= '<text x="' . $tx . '" y="' . ($ty + 20) . '" text-anchor="' . $anchor . '" class="ilu-sub">' . $sub . '</text>';
    }
    return $svg . '</svg>';
}
