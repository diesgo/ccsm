<?php

$catalogosCombinados = [];
foreach (Idioma::opciones() as $codigoCatalogo => $nombreCatalogo) {
    $mensajesCatalogo = require __DIR__ . '/idiomas/' . $codigoCatalogo . '.php';
    if (!is_array($mensajesCatalogo)) {
        throw new LogicException('El catálogo de idioma no es válido: ' . $codigoCatalogo);
    }
    foreach ($mensajesCatalogo as $claveCatalogo => $textoCatalogo) {
        if (!is_string($claveCatalogo) || !is_string($textoCatalogo)) {
            throw new LogicException('El catálogo contiene una traducción no válida: ' . $codigoCatalogo);
        }
        $catalogosCombinados[$claveCatalogo][$codigoCatalogo] = $textoCatalogo;
    }
}
return $catalogosCombinados;
