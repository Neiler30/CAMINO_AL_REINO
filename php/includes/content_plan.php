<?php
declare(strict_types=1);

// Orden y nombres proceden del catálogo de la campaña. Los extremos son inclusivos.
const CONTENT_COLLECTIONS = [
    5=>'Pentateuco', 17=>'Históricos del Antiguo Testamento', 22=>'Poéticos y sapienciales',
    27=>'Profetas mayores', 39=>'Profetas menores', 43=>'Evangelios', 44=>'Hechos',
    57=>'Epístolas paulinas', 65=>'Hebreos y epístolas generales', 66=>'Apocalipsis'
];
const CONTENT_LEVELS = 30;
const CONTENT_SLOTS = 10;
// Cifra del resumen editorial, solo para señalar diferencias con el desglose.
const CONTENT_DECLARED_SPECIAL_LEVELS = 591;

function content_collection(int $order): string {
    foreach (CONTENT_COLLECTIONS as $end=>$name) if ($order <= $end) return $name;
    throw new InvalidArgumentException('Libro fuera del catálogo');
}

function content_plan(int $order): array {
    [$slots,$levels] = match (true) {
        $order <= 5 => [1,[10,20,30]],
        $order <= 17 => [1,range(6,30,6)],
        $order <= 22 => [2,range(5,30,5)],
        $order <= 39 => [2,[4,8,12,16,20,24,27,30]],
        $order <= 44 => [2,range(3,30,3)],
        $order <= 57 => [2,[3,5,8,10,13,15,18,20,23,25,28,30]],
        $order <= 65 => [3,range(2,30,2)],
        $order === 66 => [3,[2,3,5,6,8,9,11,12,14,15,17,18,20,21,23,24,26,27,29,30]],
        default => throw new InvalidArgumentException('Libro fuera del catálogo')
    };
    return array_fill_keys($levels,$slots);
}
