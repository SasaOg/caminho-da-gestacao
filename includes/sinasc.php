<?php
// Referência pública e agregada: SINASC 2025 (dados finais), TabNet/DATASUS, consultado em 21/12/2026.
// Nascidos vivos por residência da mãe. Nenhuma pessoa identificável.
const SINASC_FONTE = 'SINASC 2025, Ministério da Saúde (TabNet/DATASUS)';

// % de nascidos vivos cuja mãe NÃO fez as 7 consultas de pré-natal recomendadas (inclui ignorado no total)
const SINASC_SEM_7_CONSULTAS = [
    'RR' => 43.0, 'AP' => 39.7, 'AC' => 37.9, 'PA' => 34.6, 'AM' => 33.5, 'RO' => 22.3, 'TO' => 20.8,
    'MA' => 30.3, 'BA' => 23.8, 'SE' => 23.6, 'PB' => 22.4, 'PI' => 21.5, 'RN' => 20.0, 'AL' => 19.9, 'PE' => 19.2, 'CE' => 16.5,
    'ES' => 22.4, 'RJ' => 19.9, 'MG' => 16.3, 'SP' => 15.9,
    'RS' => 15.2, 'SC' => 15.0, 'PR' => 10.6,
    'DF' => 21.8, 'GO' => 21.7, 'MT' => 20.0, 'MS' => 19.7,
];
const SINASC_BRASIL = [
    'sem_7_consultas' => 20.0, 'adolescentes' => 11.3, 'mais_35' => 17.9,
    'raca' => ['Parda' => 55.6, 'Branca' => 33.1, 'Preta' => 8.1, 'Indígena' => 1.3, 'Amarela' => 0.4],
];
