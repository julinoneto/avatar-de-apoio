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

/**
 * Decide qual arquivo de config usar: o real (customizado localmente, fora do git) se
 * existir, senão o `.example` correspondente (esse sim versionado).
 *
 * Isso permite que o projeto funcione com uma demonstração pronta assim que é clonado,
 * mesmo antes de alguém copiar e preencher os arquivos reais — e, uma vez que os
 * arquivos reais existirem (config/frames.php, config/site.php), eles têm prioridade e
 * nunca são tocados por uma atualização vinda do repositório original (ver .gitignore).
 *
 * @param string $realPath    Caminho absoluto do arquivo real (ex: __DIR__.'/frames.php').
 * @param string $examplePath Caminho absoluto do arquivo .example correspondente.
 * @return string O caminho vencedor (real ou example) — use com require/require_once.
 */
function resolve_config_path($realPath, $examplePath)
{
    return is_file($realPath) ? $realPath : $examplePath;
}

/**
 * Resolve o caminho (relativo à raiz do projeto) de uma imagem de moldura/miniatura
 * dentro da pasta indicada — sem cruzar entre pastas.
 *
 * Importante: essa função NÃO cai automaticamente da pasta real pra pasta de exemplo
 * por arquivo. Isso é proposital: se você já tem seu config/frames.php real e apaga o
 * PNG de uma moldura, o objetivo é que ela suma da página (ver o filtro em index.php),
 * não que reapareça sozinha com a arte de demonstração no lugar. A pasta de exemplo só
 * entra em jogo como um todo, quando config/frames.php nem existe ainda (ver
 * resolve_config_path() e como index.php escolhe $framesImgDir).
 *
 * @param string $filename Nome do arquivo (ex: "tocom.png").
 * @param string $baseDir  Pasta onde procurar, relativa à raiz do projeto
 *                         (ex: "img/frames/" ou "img/frames.example/").
 * @return string|null Caminho relativo pronto pra usar, ou null se o arquivo não existir.
 */
function resolve_frame_asset($filename, $baseDir)
{
    if ($filename === '' || $filename === null) {
        return null;
    }
    if (is_file(__DIR__ . '/../' . $baseDir . $filename)) {
        return $baseDir . $filename;
    }
    return null;
}

/**
 * Resolve a imagem de destaque (hero) configurada em config/site.php
 * ('hero_bg_image'). Ao contrário das molduras, aqui SEMPRE existe uma imagem de
 * exemplo versionada disponível como fallback (img/hero-bg.example.jpg) — não faz
 * sentido "esconder" a foto de destaque, então se o caminho configurado não existir em
 * disco (por exemplo, arquivo apagado por engano), a página cai pra demonstração em vez
 * de ficar com um espaço em branco.
 *
 * @param string $configuredPath Caminho relativo vindo de config/site.php.
 * @return string|null Caminho relativo pronto pra usar, ou null se nada for encontrado.
 */
function resolve_hero_bg($configuredPath)
{
    if ($configuredPath && is_file(__DIR__ . '/../' . $configuredPath)) {
        return $configuredPath;
    }
    if (is_file(__DIR__ . '/../img/hero-bg.example.jpg')) {
        return 'img/hero-bg.example.jpg';
    }
    return null;
}
