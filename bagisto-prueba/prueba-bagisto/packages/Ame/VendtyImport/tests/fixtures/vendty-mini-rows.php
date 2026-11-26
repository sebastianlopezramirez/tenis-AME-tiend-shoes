<?php

/*
 * AMÉ SHOW ROOM · Importador de Vendty (Spec 001)
 * Copyright (c) 2026 Sebastian Lopez Ramirez. Todos los derechos reservados.
 *
 * Rows of vendty-mini.xlsx and the expected outcome of each one.
 * Excel row = index + 2 (row 1 is the header).
 * expect: 'import' | 'ignore' (RF-01, silent) | 'reject' (RF-07, goes to the report)
 */

return [
    // 2-3 · decimal comma size "8,5" → US 8.5; two sizes of the same product (RF-09)
    ['data' => ['TENIS', ' NIKE AF1 CLASICO 2026/NIKE/HOMBRE/8,5 HOMBRE/blanco completo', 90001, 135000, 2], 'expect' => 'import', 'case' => 'talla con coma'],
    ['data' => ['TENIS', ' NIKE AF1 CLASICO 2026/NIKE/HOMBRE/9,5 HOMBRE/blanco completo', 90002, 135000, 1], 'expect' => 'import', 'case' => 'segunda talla del mismo producto'],
    // 4 · same model and color for MUJER → a different product (RF-09)
    ['data' => ['TENIS', ' NIKE AF1 CLASICO 2026/NIKE/MUJER/7 MUJER/blanco completo', 90003, 135000, 3], 'expect' => 'import', 'case' => 'mismo modelo en mujer'],
    // 5 · misspelled brand NKE → NIKE (RF-06)
    ['data' => ['TENIS', ' NIKE TN 2025/NKE/HOMBRE/10 HOMBRE/negro completo', 90004, 135000, 1], 'expect' => 'import', 'case' => 'marca mal escrita'],
    // 6 · REEBOOK → REEBOK, and REEBOK does not exist yet → new brand (RF-06, RF-11)
    ['data' => ['TENIS', ' REEBOK CLUB C/REEBOOK/HOMBRE/9,5 HOMBRE/blanco verde', 90005, 135000, 1], 'expect' => 'import', 'case' => 'marca nueva'],
    // 7 · empty brand (RF-07)
    ['data' => ['TENIS', ' ADIDAS SAMBA 2026//MUJER/7 MUJER/negro blanco', 90006, 135000, 1], 'expect' => 'reject', 'case' => 'sin marca'],
    // 8-9 · same code twice in the same file → both rejected (RF-07)
    ['data' => ['TENIS', ' NIKE TN 2025/NIKE/HOMBRE/11 HOMBRE/negro completo', 90007, 135000, 1], 'expect' => 'reject', 'case' => 'código repetido (1)'],
    ['data' => ['TENIS', ' NIKE TN 2025/NIKE/HOMBRE/9,5 HOMBRE/negro completo', 90007, 135000, 1], 'expect' => 'reject', 'case' => 'código repetido (2)'],
    // 10 · UNISEX → categories Hombre and Mujer (RF-10)
    ['data' => ['TENIS', ' NIKE DN 2025/NIKE/UNISEX/8 UNISEX/gris morado', 90008, 135000, 1], 'expect' => 'import', 'case' => 'unisex'],
    // 11 · color with no option → new color "iris" (RF-08)
    ['data' => ['TENIS', ' NEW BALANCE 530/NEW BALANCE/MUJER/6,5 MUJER/iris', 90009, 135000, 2], 'expect' => 'import', 'case' => 'color nuevo'],
    // 12 · other category → ignored (RF-01)
    ['data' => ['ROPA', ' CAMISETA BASICA/NIKE/HOMBRE/M HOMBRE/negro', 90010, 60000, 5], 'expect' => 'ignore', 'case' => 'ropa'],
    // 13 · zero units → ignored (RF-01)
    ['data' => ['TENIS', ' NIKE 2090/NIKE/HOMBRE/7 HOMBRE/blanco iris', 90011, 105000, 0], 'expect' => 'ignore', 'case' => 'sin stock'],
    // 14 · size out of scale (12 US is not handled) → rejected (RF-07)
    ['data' => ['TENIS', ' NIKE AF1 CLASICO 2026/NIKE/HOMBRE/12 HOMBRE/blanco completo', 90012, 135000, 1], 'expect' => 'reject', 'case' => 'talla fuera de escala'],
    // 15 · outlet lot without size → rejected (RF-07)
    ['data' => ['TENIS', ' LOTE OUTLET/VARIOS/HOMBRE//varios', 90013, 50000, 20], 'expect' => 'reject', 'case' => 'lote sin talla'],
    // 16 · "PLAN SEPARE" category → ignored (RF-01)
    ['data' => ['PLAN SEPARE', ' NIKE TN 2025/NIKE/HOMBRE/9,5 HOMBRE/negro completo', 90014, 135000, 1], 'expect' => 'ignore', 'case' => 'plan separe'],
    // 17 · accent and capitals "Café" → cafe (RF-06, RF-08)
    ['data' => ['TENIS', ' ASICS GEL KAYANO/ASICS/MUJER/8 MUJER/Café beige', 90015, 135000, 1], 'expect' => 'import', 'case' => 'color con tilde'],
    // 18 · different price + extra spaces (RF-03)
    ['data' => ['TENIS', '  ON CLOUD 5 / ON / HOMBRE / 9,5 HOMBRE / negro blanco ', 90016, 145000, 1], 'expect' => 'import', 'case' => 'precio distinto y espacios'],
];
