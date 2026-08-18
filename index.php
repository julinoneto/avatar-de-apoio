<?php
require_once __DIR__ . '/config/helpers.php';

// Escolhe o config real (fora do git, customização de cada instalação) se existir, ou
// cai pro .example correspondente (esse sim versionado) — ver "Configuração inicial" no
// README. As imagens seguem a MESMA escolha (real → img/frames/, example →
// img/frames.example/): não misturamos as duas pastas por arquivo, pra que apagar um
// PNG do seu config real realmente esconda a moldura, em vez dela reaparecer sozinha
// com a arte de demonstração.
$framesConfigPath = resolve_config_path(__DIR__ . '/config/frames.php', __DIR__ . '/config/frames.example.php');
$FRAMES = require $framesConfigPath;
$framesImgDir = (basename($framesConfigPath) === 'frames.example.php') ? 'img/frames.example/' : 'img/frames/';

$sitePath = resolve_config_path(__DIR__ . '/config/site.php', __DIR__ . '/config/site.example.php');
$SITE = require $sitePath;

// Resolve os dois arquivos de cada moldura (arte + miniatura) dentro de $framesImgDir e
// descarta quem não os tiver — assim uma moldura "quebrada" (arquivo apagado/renomeado
// sem atualizar o config) some da página sozinha em vez de aparecer sem imagem.
$FRAMES = array_values(array_filter(array_map(function ($f) use ($framesImgDir) {
    $overlayPath = resolve_frame_asset($f['overlay'], $framesImgDir);
    $thumbPath   = resolve_frame_asset($f['thumb'], $framesImgDir);
    if (!$overlayPath || !$thumbPath) {
        error_log(sprintf(
            'avatar-de-apoio: moldura "%s" ignorada — arquivo(s) ausente(s) em %s (%s%s).',
            $f['id'],
            $framesImgDir,
            $overlayPath ? '' : $f['overlay'] . ' ',
            $thumbPath ? '' : $f['thumb']
        ));
        return null;
    }
    $f['overlay_path'] = $overlayPath;
    $f['thumb_path']   = $thumbPath;
    return $f;
}, $FRAMES)));

if (empty($FRAMES)) {
    // Nunca deixa a página quebrar se nenhuma moldura tiver os arquivos presentes em
    // nenhuma das duas pastas (real ou exemplo).
    $FRAMES = [[
        'id' => 'default', 'title' => 'Padrão', 'overlay_path' => '', 'thumb_path' => '',
    ]];
}

$defaultFrame = $FRAMES[0];
$heroBg = resolve_hero_bg($SITE['hero_bg_image']);

// Payload enxuto pro JS (só o que ele precisa: id + caminho já resolvido do overlay).
$framesForJs = array_map(function ($f) {
    return [
        'id'      => $f['id'],
        'overlay' => asset_v($f['overlay_path']),
    ];
}, $FRAMES);

// Título usado no menu nativo de compartilhamento (navigator.share, só em celular) — o
// mesmo texto do título grande da página (campo 'title' de config/site.php), mas em
// texto puro (sem a tag <br>, que não faz sentido nesse contexto).
$shareTitle = trim(strip_tags(str_replace(['<br>', '<br/>', '<br />'], ' ', $SITE['title'])));
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?php echo htmlspecialchars($SITE['page_title']); ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700;800&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo asset_v('style.css'); ?>">
<meta property="og:image" content="">
    <meta property="og:image:width" content="1000">
    <meta property="og:image:height" content="1000">
    <meta property="og:title" content="<?php echo $SITE['title']; /* campo permite <br>, ver config/site.php */ ?>">
    <meta property="og:description" content="<?php echo htmlspecialchars($SITE['lede']); ?>">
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
    <div class="hero-photo" aria-hidden="true" style="background-image:url('<?php echo $heroBg ? asset_v($heroBg) : ''; ?>')"></div>
    <div class="hero-photo-xs" style="background-image:url('<?php echo $heroBg ? asset_v($heroBg) : ''; ?>')"></div>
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
              <img id="bannerImg" class="banner-img" src="<?php echo asset_v($defaultFrame['overlay_path']); ?>" alt="">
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
            <span class="opt-swatch" style="background-image:url('<?php echo asset_v($frame['thumb_path']); ?>')"></span>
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
  // Textos de config/site.php usados pelo script.js no compartilhamento nativo
  // (navigator.share, só em celular) — em vez de ficarem hardcoded ali.
  window.AVATAR_SITE = <?php echo json_encode([
      'share_title' => $shareTitle,
      'share_text'  => $SITE['share_text'],
  ], JSON_UNESCAPED_UNICODE); ?>;
</script>
<script src="<?php echo asset_v('script.js'); ?>"></script>
</body>
</html>
