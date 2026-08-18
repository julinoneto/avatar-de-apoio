(function () {
  "use strict";

  // ---------- config das molduras ----------
  // A lista de molduras vem de config/frames.php (injetada pelo index.php como
  // window.AVATAR_FRAMES) — não fica mais hardcoded aqui. Pra adicionar/remover uma
  // moldura, mexe só no config/frames.php; esse arquivo não precisa de nenhuma alteração.
  var FRAMES = {};
  (window.AVATAR_FRAMES || []).forEach(function (f) {
    FRAMES[f.id] = { overlay: f.overlay };
  });
  if (!Object.keys(FRAMES).length) {
    console.error("Nenhuma moldura configurada — confira config/frames.php.");
  }

  // pré-carrega todas as artes oficiais (usadas tanto na prévia quanto no PNG final)
  var overlayImages = {};
  Object.keys(FRAMES).forEach(function (key) {
    var img = new Image();
    img.src = FRAMES[key].overlay;
    overlayImages[key] = img;
  });

  var el = {
    avatarCircle: document.getElementById("avatarCircle"),
    avatarInner: document.getElementById("avatarInner"),
    userPhoto: document.getElementById("userPhoto"),
    placeholder: document.getElementById("avatarPlaceholder"),
    dragHint: document.getElementById("dragHint"),
    fileInput: document.getElementById("fileInput"),
    btnUpload: document.getElementById("btnUpload"),
    zoomControl: document.getElementById("zoomControl"),
    zoomSlider: document.getElementById("zoomSlider"),
    zoomOut: document.getElementById("zoomOut"),
    zoomIn: document.getElementById("zoomIn"),
    bannerImg: document.getElementById("bannerImg"),
    frameOpts: Array.prototype.slice.call(document.querySelectorAll(".frame-opt")),
    btnDownload: document.getElementById("btnDownload"),
    downloadError: document.getElementById("downloadError"),
    canvas: document.getElementById("renderCanvas")
  };

  // moldura inicial: a que o index.php já marcou em data-frame (1º item de FRAMES lá do
  // config), com fallback pra primeira chave conhecida caso o atributo não exista por algum motivo
  var state = {
    frame: (el.avatarCircle && el.avatarCircle.dataset.frame) || Object.keys(FRAMES)[0],
    zoom: 1,
    offsetXFrac: 0, // deslocamento horizontal, fração do diâmetro do círculo
    offsetYFrac: 0, // deslocamento vertical, fração do diâmetro do círculo
    img: null // HTMLImageElement da foto do usuário
  };

  // marca a moldura inicial como ativa (o PHP já faz isso no HTML, aqui é só reforço
  // caso state.frame tenha caído no fallback)
  el.frameOpts.forEach(function (btn) {
    if (btn.dataset.frame === state.frame) btn.classList.add("active");
  });

  // ---------- upload de foto ----------
  el.btnUpload.addEventListener("click", function () {
    el.fileInput.click();
  });

  el.fileInput.addEventListener("change", function (e) {
    var file = e.target.files && e.target.files[0];
    if (!file) return;

    var reader = new FileReader();
    reader.onload = function (ev) {
      var image = new Image();
      image.onload = function () {
        state.img = image;
        el.userPhoto.src = ev.target.result;
        el.userPhoto.style.display = "block";
        el.placeholder.style.display = "none";

        state.zoom = 1;
        state.offsetXFrac = 0;
        state.offsetYFrac = 0;
        el.zoomSlider.value = 100;
        applyTransform();

        el.zoomControl.hidden = false;
        el.btnDownload.disabled = false;

        el.dragHint.classList.add("visible");
        clearTimeout(state.hintTimer);
        state.hintTimer = setTimeout(function () {
          el.dragHint.classList.remove("visible");
        }, 2600);
      };
      image.src = ev.target.result;
    };
    reader.readAsDataURL(file);
  });

  // ---------- zoom + posição (pan) ----------

  // calcula o quanto dá pra arrastar (em fração do diâmetro) sem revelar espaço vazio,
  // considerando a proporção real da foto e o zoom atual
  function getMaxOffsetFrac(zoom) {
    if (!state.img) return { x: 0, y: 0 };
    var iw = state.img.naturalWidth, ih = state.img.naturalHeight;
    var scale = Math.max(1 / iw, 1 / ih) * zoom; // diâmetro do círculo = 1 (unidade)
    var dw = iw * scale, dh = ih * scale;
    return {
      x: Math.max(0, (dw - 1) / 2),
      y: Math.max(0, (dh - 1) / 2)
    };
  }

  function clampOffsets() {
    var max = getMaxOffsetFrac(state.zoom);
    state.offsetXFrac = Math.max(-max.x, Math.min(max.x, state.offsetXFrac));
    state.offsetYFrac = Math.max(-max.y, Math.min(max.y, state.offsetYFrac));
  }

  // Posiciona a <img> da prévia com a MESMA fórmula usada no canvas final
  // (drawUserPhotoFull), em vez de depender de object-fit:cover + transform do
  // navegador. Isso evita divergências entre prévia e download: em fotos muito
  // verticais, a combinação object-fit:cover + transform fazia o navegador
  // recortar a prévia de forma diferente do que o canvas desenhava (o download
  // sempre saía certo porque o canvas nunca usou object-fit, só essa fórmula).
  function applyTransform() {
    clampOffsets();
    if (!state.img) return;

    // container é sempre quadrado (aspect-ratio:1/1), então width==height
    var size = el.avatarInner.clientWidth || 1;
    var iw = state.img.naturalWidth, ih = state.img.naturalHeight;
    var scale = Math.max(size / iw, size / ih) * state.zoom;
    var dw = iw * scale;
    var dh = ih * scale;
    var dx = size / 2 - dw / 2 + state.offsetXFrac * size;
    var dy = size / 2 - dh / 2 + state.offsetYFrac * size;

    el.userPhoto.style.width = dw + "px";
    el.userPhoto.style.height = dh + "px";
    el.userPhoto.style.transform = "translate(" + dx + "px, " + dy + "px)";
  }

  el.zoomSlider.addEventListener("input", function () {
    state.zoom = parseInt(el.zoomSlider.value, 10) / 100;
    applyTransform();
  });

  el.zoomOut.addEventListener("click", function () {
    el.zoomSlider.value = Math.max(100, parseInt(el.zoomSlider.value, 10) - 10);
    el.zoomSlider.dispatchEvent(new Event("input"));
  });

  el.zoomIn.addEventListener("click", function () {
    el.zoomSlider.value = Math.min(250, parseInt(el.zoomSlider.value, 10) + 10);
    el.zoomSlider.dispatchEvent(new Event("input"));
  });

  // ---------- arrastar a foto (mouse e toque) ----------
  var drag = { active: false, startX: 0, startY: 0, startOffX: 0, startOffY: 0 };

  function dragStart(clientX, clientY) {
    if (!state.img) return;
    drag.active = true;
    drag.startX = clientX;
    drag.startY = clientY;
    drag.startOffX = state.offsetXFrac;
    drag.startOffY = state.offsetYFrac;
    el.dragHint.classList.remove("visible");
  }

  function dragMove(clientX, clientY) {
    if (!drag.active) return;
    var w = el.avatarInner.clientWidth || 1;
    var h = el.avatarInner.clientHeight || 1;
    var dxFrac = (clientX - drag.startX) / w;
    var dyFrac = (clientY - drag.startY) / h;
    state.offsetXFrac = drag.startOffX + dxFrac;
    state.offsetYFrac = drag.startOffY + dyFrac;
    applyTransform();
  }

  function dragEnd() {
    drag.active = false;
  }

  // mouse
  el.userPhoto.addEventListener("mousedown", function (e) {
    dragStart(e.clientX, e.clientY);
    e.preventDefault();
  });
  window.addEventListener("mousemove", function (e) {
    dragMove(e.clientX, e.clientY);
  });
  window.addEventListener("mouseup", dragEnd);

  // toque
  el.userPhoto.addEventListener("touchstart", function (e) {
    var t = e.touches[0];
    dragStart(t.clientX, t.clientY);
  }, { passive: true });
  el.userPhoto.addEventListener("touchmove", function (e) {
    var t = e.touches[0];
    dragMove(t.clientX, t.clientY);
    e.preventDefault();
  }, { passive: false });
  el.userPhoto.addEventListener("touchend", dragEnd);
  el.userPhoto.addEventListener("touchcancel", dragEnd);

  // ---------- troca de moldura ----------
  el.frameOpts.forEach(function (btn) {
    btn.addEventListener("click", function () {
      state.frame = btn.dataset.frame;
      el.frameOpts.forEach(function (b) { b.classList.remove("active"); });
      btn.classList.add("active");

      var cfg = FRAMES[state.frame];
      el.bannerImg.src = cfg.overlay;
    });
  });

  // ---------- geração do PNG final ----------

  function drawUserPhotoFull(ctx, size, image, zoom, offsetXFrac, offsetYFrac) {
    // preenche o quadrado inteiro (sem recorte circular) usando a mesma lógica de
    // zoom/posição calibrada na prévia (onde o "diâmetro" de referência é o próprio
    // tamanho da caixa do avatar), então o enquadramento escolhido pelo usuário
    // fica igual, só sem a máscara redonda por cima.
    ctx.save();

    // fundo (caso a foto tenha transparência)
    ctx.fillStyle = "#FBF7EE";
    ctx.fillRect(0, 0, size, size);

    var iw = image.naturalWidth, ih = image.naturalHeight;
    var scale = Math.max(size / iw, size / ih) * zoom;
    var dw = iw * scale, dh = ih * scale;
    var dx = size / 2 - dw / 2 + offsetXFrac * size;
    var dy = size / 2 - dh / 2 + offsetYFrac * size;

    ctx.drawImage(image, dx, dy, dw, dh);
    ctx.restore();
  }

  // desenha a arte oficial (PNG com transparência) sobreposta na parte de baixo do círculo
  function drawOverlayImage(ctx, size, ringCy, ringOuterR, img) {
    if (!img || !img.complete || !img.naturalWidth) return;

    var diameter = ringOuterR * 2;
    var overlayW = diameter * 1;
    var overlayH = overlayW * (img.naturalHeight / img.naturalWidth);

    var bottomGap = diameter * 0; // mesma proporção do "bottom:0%" usado na prévia (CSS)
    var overlayBottom = ringCy + ringOuterR - bottomGap;
    var overlayY = overlayBottom - overlayH;
    var overlayX = size / 2 - overlayW / 2;

    ctx.save();
    ctx.shadowColor = "rgba(15,46,82,0.35)";
    ctx.shadowBlur = size * 0.012;
    ctx.shadowOffsetY = size * 0.004;
    ctx.drawImage(img, overlayX, overlayY, overlayW, overlayH);
    ctx.restore();
  }

  function renderFinal() {
    var size = el.canvas.width; // 1080
    var ctx = el.canvas.getContext("2d");
    ctx.clearRect(0, 0, size, size);

    // imagem final: foto quadrada normal (sem máscara circular, sem anel branco,
    // sem fundo preto) — a máscara redonda fica só na prévia, pra dar a ideia de
    // como vai ficar em perfis redondos (WhatsApp, Instagram etc.)
    var ringOuterR = size / 2;
    var ringCy = size / 2;

    drawUserPhotoFull(ctx, size, state.img, state.zoom, state.offsetXFrac, state.offsetYFrac);
    drawOverlayImage(ctx, size, ringCy, ringOuterR, overlayImages[state.frame]);
  }

  // converte um dataURL (base64) em Blob de forma síncrona
  function dataURLToBlob(dataURL) {
    var parts = dataURL.split(",");
    var mime = parts[0].match(/:(.*?);/)[1];
    var binary = atob(parts[1]);
    var array = new Uint8Array(binary.length);
    for (var i = 0; i < binary.length; i++) array[i] = binary.charCodeAt(i);
    return new Blob([array], { type: mime });
  }

  function downloadBlob(blob, fileName) {
    var url = URL.createObjectURL(blob);
    var a = document.createElement("a");
    a.href = url;
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
  }

  // usa a folha de compartilhamento (navigator.share) apenas em celular — é lá que
  // isso realmente ajuda (ex.: salvar direto no rolo da câmera do iPhone). Em
  // desktop/notebook (Mac, Windows, Linux) o comportamento esperado é o download
  // direto do arquivo, então nem tentamos o share ali.
  function isMobileDevice() {
    return /iPhone|iPad|iPod|Android/i.test(navigator.userAgent);
  }

  el.btnDownload.addEventListener("click", function () {
    if (!state.img) return;
    hideDownloadError();

    // IMPORTANTE: tudo aqui roda de forma síncrona, sem await/Promise antes do
    // navigator.share — no iPhone, qualquer etapa assíncrona antes dessa chamada
    // faz o Safari "esquecer" que a ação veio de um toque do usuário e ele
    // recusa abrir o menu nativo, caindo direto no download simples.
    var fileName = "avatar-com-botelho.png";
    var dataURL;
    try {
      renderFinal();
      dataURL = el.canvas.toDataURL("image/png");
    } catch (err) {
      // Isso acontece (SecurityError: "Tainted canvases may not be exported")
      // quando a página é aberta direto do arquivo (file://) em vez de servida
      // por um servidor http/https. Em produção, hospedada normalmente, isso
      // não ocorre — mas avisamos o usuário em vez de falhar em silêncio.
      console.error("Falha ao gerar a imagem final:", err);
      showDownloadError(
        err && err.name === "SecurityError"
          ? "Não foi possível gerar a imagem porque a página está sendo aberta diretamente do arquivo (file://). Publique/sirva a pasta em um servidor (http/https) para o download funcionar."
          : "Não foi possível gerar a imagem. Tente novamente ou use outro navegador."
      );
      return;
    }

    var blob;
    try {
      blob = dataURLToBlob(dataURL);
    } catch (err) {
      console.error("Falha ao converter a imagem:", err);
      showDownloadError("Não foi possível preparar o arquivo para download. Tente novamente.");
      return;
    }

    var file = null;
    try {
      file = new File([blob], fileName, { type: "image/png" });
    } catch (e) {
      file = null;
    }

    if (isMobileDevice() && file && navigator.canShare && navigator.canShare({ files: [file] })) {
      try {
        navigator.share({
          files: [file],
          title: "Meu avatar com Botelho",
          text: "Eu já tô com Botelho 15650. Agora faça seu avatar e entre nessa também! https://linktr.ee/eduardobotelhooficial"
        }).catch(function () {
          /* usuário cancelou o compartilhamento — não faz nada */
        });
        return;
      } catch (err) {
        // se o navigator.share falhar de forma síncrona, cai no download direto abaixo
        console.error("Falha ao compartilhar:", err);
      }
    }

    // desktop / navegadores sem suporte a compartilhamento de arquivos: baixa direto
    try {
      downloadBlob(blob, fileName);
    } catch (err) {
      console.error("Falha ao baixar:", err);
      showDownloadError("Não foi possível iniciar o download. Tente novamente.");
    }
  });

  function showDownloadError(msg) {
    if (!el.downloadError) return;
    el.downloadError.textContent = msg;
    el.downloadError.hidden = false;
  }

  function hideDownloadError() {
    if (!el.downloadError) return;
    el.downloadError.hidden = true;
  }
})();
