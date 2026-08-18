<?php
require_once __DIR__ . '/config/helpers.php';
$FRAMES = require __DIR__ . '/config/frames.php';
$SITE = require __DIR__ . '/config/site.php';

// Só mantém no seletor as molduras cujos dois arquivos (arte + miniatura) realmente
// existem dentro de img/frames/. Assim, se alguém apagar/renomear um PNG sem tirar o
// item correspondente de config/frames.php, a moldura "quebrada" some da página sozinha
// em vez de aparecer sem imagem.
$FRAMES = array_values(array_filter($FRAMES, function ($f) {
    $overlayOk = is_file(__DIR__ . '/img/frames/' . $f['overlay']);
    $thumbOk   = is_file(__DIR__ . '/img/frames/' . $f['thumb']);
    if (!$overlayOk || !$thumbOk) {
        error_log(sprintf(
            'avatar-de-apoio: moldura "%s" ignorada — arquivo(s) ausente(s) em img/frames/ (%s%s).',
            $f['id'],
            $overlayOk ? '' : $f['overlay'] . ' ',
            $thumbOk ? '' : $f['thumb']
        ));
    }
    return $overlayOk && $thumbOk;
}));

if (empty($FRAMES)) {
    // Nunca deixa a página quebrar se nenhuma moldura configurada tiver os arquivos
    // presentes (ex: todos os PNGs/thumbs foram apagados sem querer).
    $FRAMES = [[
        'id' => 'default', 'title' => 'Padrão', 'overlay' => '', 'thumb' => '',
    ]];
}

$defaultFrame = $FRAMES[0];

// Payload enxuto pro JS (só o que ele precisa: id + caminho já resolvido do overlay).
$framesForJs = array_map(function ($f) {
    return [
        'id'      => $f['id'],
        'overlay' => asset_v('img/frames/' . $f['overlay']),
    ];
}, $FRAMES);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sua foto com Botelho | Botelho 15650</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo asset_v('style.css'); ?>">
<meta property="og:image" content="https://eduardobotelho.com.br/avatar/img/bg-botelho.jpg?v=2">
    <meta property="og:image:width" content="1000">
    <meta property="og:image:height" content="1000">
    <meta property="og:title" content="Sua foto com Botelho | Botelho 15650">
    <meta property="og:description" content="Nasci em Livramento, cresci em Cuiabá e aprendi cedo, na roça, na feira e no estudo, o valor do trabalho.
Carrego comigo a fé, a família e o amor por Mato Grosso.
Sou candidato a deputado estadual pelo MDB.">
    <meta property="og:url" content="https://eduardobotelho.com.br/avatar">
    <meta property="og:type" content="website">
</head>
<body>

<main>
  <section class="hero">
    <div class="hero-copy">
      <p class="eyebrow"><?php echo htmlspecialchars($SITE['eyebrow']); ?></p>
      <h1><?php echo $SITE['title']; /* campo permite <br>, ver config/site.php */ ?></h1>
      <p class="lede"><?php echo htmlspecialchars($SITE['lede']); ?></p>

      <ol class="steps">
        <li><span class="num">01</span> Escolha sua foto</li>
        <li><span class="num">02</span> Selecione uma moldura</li>
        <li><span class="num">03</span> Baixe e compartilhe</li>
      </ol>
    </div>
    <div class="hero-photo" aria-hidden="true" style="background-image:url('<?php echo asset_v($SITE['hero_bg_image']); ?>')"></div>
    <div class="hero-photo-xs" style="background-image:url('<?php echo asset_v($SITE['hero_bg_image']); ?>')"></div>
  </section>

  <section class="builder">
    <div class="card">

      <div class="avatar-stage">
        <div class="avatar-circle" id="avatarCircle" data-frame="<?php echo htmlspecialchars($defaultFrame['id']); ?>">
          <div class="ring"></div>
          <div class="avatar-inner" id="avatarInner">
            <img id="userPhoto" class="user-photo" alt="" style="display:none" draggable="false">
            <div class="avatar-placeholder" id="avatarPlaceholder">
              <span>Sua foto aparece aqui</span>
              <small>toque em &ldquo;Escolher foto&rdquo;</small>
            </div>
            <div class="drag-hint" id="dragHint">Arraste para ajustar</div>
            <div class="banner" id="avatarBanner">
              <img id="bannerImg" class="banner-img" src="<?php echo asset_v('img/frames/' . $defaultFrame['overlay']); ?>" alt="">
            </div>
          </div>
        </div>
      </div>

      <input type="file" id="fileInput" accept="image/*" hidden>
      <button class="btn-upload" id="btnUpload">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
        Escolher foto
      </button>

      <div class="zoom-control" id="zoomControl" hidden>
        <span class="zoom-label">Ajustar zoom</span>
        <div class="zoom-row">
          <button class="zoom-btn" id="zoomOut" aria-label="Diminuir zoom">&minus;</button>
          <input type="range" id="zoomSlider" min="100" max="250" value="100">
          <button class="zoom-btn" id="zoomIn" aria-label="Aumentar zoom">+</button>
        </div>
      </div>

      <div class="frame-picker">
        <p class="section-label">ESCOLHA A ARTE</p>
        <div class="frame-options">
          <?php foreach ($FRAMES as $i => $frame): ?>
          <button class="frame-opt<?php echo $i === 0 ? ' active' : ''; ?>" data-frame="<?php echo htmlspecialchars($frame['id']); ?>">
            <span class="opt-swatch" style="background-image:url('<?php echo asset_v('img/frames/' . $frame['thumb']); ?>')"></span>
            <span class="opt-name"><?php echo htmlspecialchars($frame['title']); ?></span>
          </button>
          <?php endforeach; ?>
        </div>
      </div>

      <button class="btn-download" id="btnDownload" disabled>
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none"><path d="M12 4v11m0 0l-4-4m4 4l4-4M5 19h14" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        Baixar meu avatar
      </button>

      <p class="download-error" id="downloadError" hidden></p>

      <p class="privacy">🔒 Sua foto não sai do seu aparelho.</p>
    </div>
  </section>
</main>

<canvas id="renderCanvas" width="1080" height="1080" hidden></canvas>

<footer class="footer">
  <span><?php echo htmlspecialchars($SITE['footer_text']); ?></span>
</footer>

<script>
  // Lista de molduras vinda de config/frames.php — o script.js lê isso em vez de ter
  // os caminhos das artes hardcoded. Adicionar/remover moldura = editar só o PHP.
  window.AVATAR_FRAMES = <?php echo json_encode($framesForJs, JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?php echo asset_v('script.js'); ?>"></script>
</body>
</html>
