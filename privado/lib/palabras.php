<?php
/* Kuky — palabras clave sugeridas para pasteles, albóndigas, tamales y congelados en Manizales.
   Son sugerencias de partida armadas con lo que vende Kuky y cómo busca la gente en Google.
   El volumen real de búsquedas se confirma en Google Search Console (cuando esté conectado) o en el
   Planificador de palabras clave de Google Ads. */
declare(strict_types=1);

function palabras_grupos(): array {
    // tipo: c = quiere comprar o pedir · i = quiere aprender · l = busca cerca
    return [
        ['Pasteles y antojos en Manizales', 'Para compartir', [
            ['pasteles en Manizales', 'l'], ['pastel de pollo Manizales', 'l'], ['dónde comer en Manizales', 'l'], ['comida típica de Manizales', 'l'],
            ['domicilios Manizales', 'c'], ['pasteles a domicilio', 'c'], ['pastel de hojaldre', 'i'], ['salsa rosada', 'i'],
        ], [
            'Dónde comer los pasteles más tradicionales de Manizales',
            'Comida típica de Manizales: los antojos que todo visitante debe probar',
            'Qué pedir a domicilio en Manizales un domingo en familia',
            'Salsa rosada: el secreto de un buen pastel de pollo',
        ]],
        ['Congelados para tener en casa', 'En tu cocina', [
            ['pasteles congelados', 'c'], ['albóndigas congeladas', 'c'], ['tamales congelados', 'c'], ['comida congelada Manizales', 'l'],
            ['cómo freír pasteles congelados', 'i'], ['pasteles en freidora de aire', 'i'], ['cómo calentar un tamal', 'i'], ['cuánto dura la comida congelada', 'i'],
        ], [
            'Pasteles congelados en freidora de aire: tiempos y temperatura',
            'Cómo calentar un tamal sin que se seque',
            'Cuánto tiempo duran los congelados en el congelador',
            'Ideas para tener siempre un antojo listo en el congelador',
        ]],
        ['Reuniones, oficina y temporadas', 'Para compartir', [
            ['refrigerios para reuniones', 'c'], ['onces para oficina', 'c'], ['pasadabocas para fiestas', 'c'], ['tamales para diciembre', 'c'],
            ['novena de aguinaldos comida', 'i'], ['qué servir en una novena', 'i'], ['cuántos pasadabocas por persona', 'i'], ['refrigerios Manizales', 'l'],
        ], [
            'Qué servir en la novena de aguinaldos: ideas fáciles para compartir',
            'Refrigerios para la oficina: cuánto pedir por persona',
            'Tamales para diciembre: cuántos pedir y cómo conservarlos',
            'Pasabocas para una fiesta infantil sin complicarse',
        ]],
        ['Historia y tradición', 'Nuestra historia', [
            ['Kuky Manizales', 'l'], ['tradición manizaleña', 'i'], ['negocios tradicionales de Manizales', 'i'], ['historia de los pasteles de hojaldre', 'i'],
            ['Feria de Manizales comida', 'i'], ['qué hacer en Manizales', 'l'],
        ], [
            'Negocios con historia: los sabores que han acompañado a Manizales por décadas',
            'Qué comer en la Feria de Manizales',
            'De dónde viene el pastel de hojaldre que comemos en Colombia',
        ]],
    ];
}

function palabras_tipo(string $t): array {
    return ['c' => ['Quiere comprar', 'c'], 'i' => ['Quiere aprender', 'i'], 'l' => ['Busca cerca', 'l']][$t] ?? ['', ''];
}
