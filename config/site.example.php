<?php
/**
 * Textos e imagem de destaque da página inicial.
 *
 * Troque os valores abaixo pra adaptar o site pra outro candidato/campanha, sem precisar
 * mexer em index.php, style.css nem script.js.
 */

return [

    // Imagem de destaque (a foto grande ao lado do texto de abertura). Coloque o
    // arquivo dentro de img/ e aponte o caminho aqui (relativo à raiz do projeto).
    // Recomendado: foto vertical/quadrada, boa resolução (fica com aspect-ratio 1:1).
    'hero_bg_image' => 'img/hero-bg.example.jpg',

    // Legendinha pequena acima do título (normalmente em caixa alta).
    'eyebrow' => 'DEPUTADO PAULO 88990',

    // Título grande de abertura. Aceita a tag <br> pra forçar quebra de linha
    // (é o único campo desta lista que permite HTML — os outros são texto puro).
    'title' => 'Compromisso<br>com você',

    // Texto de apoio logo abaixo do título, antes do passo a passo (1. Escolha sua
    // foto / 2. Selecione uma moldura / 3. Baixe e compartilhe).
    'lede' => 'Monte seu avatar de apoio, mostre com quem você caminha e leve o Paulo pro seu perfil!',

    // Texto do rodapé da página (nome do candidato, cargo, CNPJ da campanha etc.).
    'footer_text' => 'Paulo — Candidato a deputado estadual por XXX - CNPJ: 00.000.000/0001-00',

    // Título da aba do navegador (a tag <title> do HTML).
    'page_title' => 'Sua foto com Paulo | Paulo 88990',

    // Texto que acompanha o compartilhamento pelo celular (menu nativo de compartilhamento
    // — navigator.share; em desktop isso não é usado, o download é direto). O título usado
    // nesse compartilhamento é o mesmo campo 'title' definido acima (sem a tag <br>). Bom
    // lugar pra colocar um link (ex: linktree, site oficial) convidando quem recebeu a foto
    // a fazer o avatar também.
    'share_text' => 'Eu já tô com Paulo 88990. Agora faça seu avatar e entre nessa também!',

];
