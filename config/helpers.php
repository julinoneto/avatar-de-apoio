<?php
/**
 * Funções auxiliares de configuração.
 */

/**
 * Monta a URL de um asset (CSS, JS ou imagem) com cache-busting automático.
 *
 * Em vez de ficar bumpando manualmente um "?v=92", "?v=93"... toda vez que edita um
 * arquivo (e esquecer de bumpar, deixando o navegador servir uma versão em cache
 * desatualizada), essa função usa a data de modificação real do arquivo como versão.
 * Ou seja: o navegador só busca a versão nova quando o arquivo realmente mudou.
 *
 * @param string $relativePath Caminho relativo à raiz do projeto (ex: "style.css",
 *                              "img/frames/tocom.png").
 * @return string Caminho com "?v=<timestamp>" anexado (ou sem "?v=" se o arquivo não
 *                 for encontrado, pra não quebrar o link).
 */
function asset_v($relativePath)
{
    $fullPath = __DIR__ . '/../' . $relativePath;
    $mtime = @filemtime($fullPath);
    if ($mtime === false) {
        return $relativePath;
    }
    return $relativePath . '?v=' . $mtime;
}
