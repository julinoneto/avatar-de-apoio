<?php
/**
 * Configuração das molduras (frames) do gerador de avatar.
 *
 * ADICIONAR uma nova moldura:
 *   1. Coloque dois arquivos dentro de img/frames/:
 *        - <id>.png        a arte transparente que fica sobreposta no avatar. Precisa ser
 *                           um PNG com FUNDO TRANSPARENTE (não uma foto/post com fundo
 *                           sólido) — só o selo/texto, sem retângulo colorido atrás.
 *                           Dica de proporção: canvas quadrado, com o conteúdo visível
 *                           ocupando uns 55–60% da largura do canvas, centralizado e
 *                           encostado perto da borda inferior. Isso é o que faz a moldura
 *                           caber certinho dentro do círculo da prévia sem estourar as
 *                           bordas nem ficar pequena demais.
 *        - <id>-thumb.jpg  uma miniatura quadrada (recomendado 500x500) usada só como
 *                           ícone de seleção no botão da moldura.
 *   2. Adicione um item no array abaixo, com esse mesmo <id>.
 *
 *   Não precisa mexer em index.php, script.js nem style.css — os três leem essa lista
 *   automaticamente.
 *
 * REMOVER uma moldura:
 *   Apague o item correspondente do array. Os arquivos em img/frames/ podem continuar lá
 *   sem problema, eles só deixam de aparecer no site.
 *
 * O PRIMEIRO item da lista é a moldura selecionada por padrão quando a página carrega.
 *
 * Campos de cada item:
 *   'id'      identificador único, sem espaços/acentos (usado no nome dos arquivos e como
 *             valor do atributo data-frame no HTML).
 *   'title'   legenda curta mostrada embaixo da miniatura, no seletor de molduras.
 *   'overlay' nome do arquivo PNG transparente dentro de img/frames/.
 *   'thumb'   nome do arquivo de miniatura dentro de img/frames/.
 */

$FRAMES = [
    [
        'id'      => 'tocom',
        'title'   => '#Tô com Botelho',
        'overlay' => 'tocom.png',
        'thumb'   => 'tocom-thumb.jpg',
    ],
    [
        'id'      => 'deputado',
        'title'   => 'Botelho 15650',
        'overlay' => 'deputado.png',
        'thumb'   => 'deputado-thumb.jpg',
    ],
    [
        'id'      => 'botjana',
        'title'   => 'Botelho + Janaina Riva',
        'overlay' => 'botjana.png',
        'thumb'   => 'botjana-thumb.jpg',
    ],
];

return $FRAMES;
