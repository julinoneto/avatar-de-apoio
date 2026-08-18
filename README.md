# avatar-de-apoio

Gerador de avatar de apoio a um candidato: o usuário sobe uma foto, escolhe uma moldura
(arte oficial de campanha) e baixa uma imagem quadrada pronta pra usar como foto de
perfil em redes sociais. Tudo roda no navegador — a foto do usuário nunca sai do
aparelho dele nem passa por nenhum servidor.

## Configuração inicial (leia antes de customizar)

Os arquivos que você vai editar pra adaptar o projeto pra sua própria campanha —
`config/frames.php`, `config/site.php`, `img/frames/` e `img/hero-bg.jpg` — **não ficam
versionados no Git de propósito**. Em vez deles, o repositório guarda versões
`.example` (`config/frames.example.php`, `config/site.example.php`,
`img/frames.example/`, `img/hero-bg.example.jpg`), que servem só de modelo/demonstração
e continuam funcionando prontas assim que você clona o projeto.

Por quê: assim, quando esse repositório receber atualizações (novas funcionalidades,
correções), você consegue puxar essas mudanças sem risco de conflito ou de perder sua
própria personalização — o Git nunca toca nos seus arquivos reais, porque eles nem
fazem parte do histórico dele.

**Pra customizar pro seu candidato/campanha:**

1. Copie os arquivos de config:
   ```bash
   cp config/frames.example.php config/frames.php
   cp config/site.example.php config/site.php
   ```
2. Edite `config/frames.php` e `config/site.php` (os reais, que você acabou de criar)
   com as suas molduras e textos.
3. Coloque suas próprias imagens em `img/frames/` (molduras) e `img/hero-bg.jpg`
   (imagem de destaque) — veja os detalhes de cada uma nas seções abaixo.

Se você pular esses passos, o site continua funcionando normalmente usando o conteúdo de
exemplo (os arquivos `.example`) — é só pra você não ficar com uma página quebrada
enquanto ainda não customizou nada.

> **Já clonou o projeto antes dessa mudança?** Se o seu clone ainda tem
> `config/frames.php`, `config/site.php` ou `img/frames/*` sendo rastreados pelo Git
> (comitados antes de existir o `.gitignore` atual), rode isso uma vez pra pararem de
> ser rastreados sem apagar os arquivos do disco:
> ```bash
> git rm -r --cached config/frames.php config/site.php img/frames img/hero-bg.jpg
> git commit -m "Para de versionar arquivos de customização local"
> git push
> ```

## Rodando localmente

É um projeto PHP simples, sem dependências (sem Composer, sem build step). Precisa só
de PHP com um servidor web na frente.

**Opção rápida (servidor embutido do PHP):**
```bash
php -S localhost:8000
```
e abrir `http://localhost:8000`.

**Opção com MAMP/XAMPP/etc.:** coloque a pasta do projeto dentro do `htdocs` (ou
equivalente) e acesse pelo endereço local do seu ambiente.

## Estrutura do projeto

```
avatar-de-apoio/
├── index.php                    página principal (monta o HTML a partir da config)
├── script.js                     toda a lógica: upload de foto, zoom/arraste, geração do PNG final
├── style.css                      estilos
├── config/
│   ├── frames.php                <- SEU arquivo real de molduras (fora do git — crie a partir do .example)
│   ├── frames.example.php         modelo/demonstração versionado, usado como fallback
│   ├── site.php                  <- SEU arquivo real de textos/imagem (fora do git — crie a partir do .example)
│   ├── site.example.php           modelo/demonstração versionado, usado como fallback
│   └── helpers.php                cache-busting + lógica de fallback real → example
└── img/
    ├── hero-bg.jpg                <- SUA imagem de destaque real (fora do git)
    ├── hero-bg.example.jpg         imagem de exemplo versionada, usada como fallback
    ├── frames/                    <- SUAS artes de moldura reais (fora do git)
    └── frames.example/             artes de exemplo versionadas, usadas como fallback
```

## Como adicionar ou remover uma moldura

Esse é o principal ponto de customização do projeto — pensado pra não precisar tocar em
HTML, CSS ou JavaScript.

**Adicionar:**

1. Coloque dois arquivos em `img/frames/`:
   - `<id>.png` — a arte transparente (a moldura em si) que fica sobreposta na foto do
     usuário. Precisa ser um PNG com **fundo transparente**, não uma foto/post com fundo
     sólido. Dica de proporção pra ficar bem enquadrada dentro do círculo da prévia:
     canvas quadrado, conteúdo visível ocupando uns 55–60% da largura do canvas,
     centralizado e encostado perto da borda inferior.
   - `<id>-thumb.jpg` — uma miniatura quadrada (recomendado 500x500) usada como ícone de
     seleção no botão da moldura.

2. Adicione um item no array `$FRAMES` em `config/frames.php`, com esse mesmo `<id>`:
   ```php
   [
       'id'      => 'minha-moldura',
       'title'   => 'Nome que aparece no seletor',
       'overlay' => 'minha-moldura.png',
       'thumb'   => 'minha-moldura-thumb.jpg',
   ],
   ```

Pronto — a moldura já aparece no site, sem precisar reiniciar nada nem editar mais nada.
O grid de seleção se reorganiza sozinho pra qualquer quantidade de molduras.

**Remover:** apague o item correspondente do array em `config/frames.php`. Os arquivos em
`img/frames/` podem continuar lá sem problema — eles só deixam de aparecer no site.

Também dá pra remover uma moldura só apagando os arquivos (`<id>.png` e `<id>-thumb.jpg`)
de `img/frames/`, sem mexer no `config/frames.php`: o `index.php` confere se os dois
arquivos de cada moldura existem antes de mostrá-la, e some com a opção automaticamente
se algum estiver faltando (sem quebrar a página nem sobrar um botão sem imagem). Isso
fica registrado no log de erros do PHP, caso queira confirmar o motivo.

**Moldura padrão:** é sempre a primeira do array cujos arquivos existem.

## Como trocar os textos e a imagem de destaque

Assim como as molduras, os principais textos da página e a foto de destaque (a imagem
grande ao lado do texto de abertura) também são configuráveis, sem precisar editar
`index.php`, `style.css` ou `script.js`. Tudo fica em `config/site.php`:

| Campo | O que é | Onde aparece |
|---|---|---|
| `hero_bg_image` | caminho da imagem de destaque | foto grande ao lado do texto de abertura |
| `eyebrow` | legenda curta acima do título | ex: "DEPUTADO PAULO" |
| `title` | título grande de abertura (aceita `<br>` pra quebrar linha) | ex: "Compromisso&lt;br&gt;com você" |
| `lede` | texto de apoio antes do passo a passo | ex: "Monte seu avatar de apoio..." |
| `footer_text` | texto do rodapé da página | nome do candidato, cargo, CNPJ etc. |
| `page_title` | título da aba do navegador | a tag `<title>` do HTML |
| `share_text` | texto do compartilhamento no celular | menu nativo de compartilhamento (`navigator.share`), só em celular — bom lugar pra um link (linktree, site oficial etc.) |

Pra trocar a imagem de destaque: coloque o novo arquivo em `img/` e atualize o caminho em
`hero_bg_image`. Pra trocar qualquer um dos textos, é só editar a string correspondente —
`eyebrow`, `lede`, `footer_text`, `page_title` e `share_text` são texto puro (sem HTML), e
`title` é o único campo que aceita a tag `<br>` caso queira controlar a quebra de linha
manualmente. O título usado no compartilhamento pelo celular reaproveita esse mesmo campo
`title` (sem a tag `<br>`), então não existe um campo separado pra ele.

Isso torna o projeto reaproveitável pra qualquer outro candidato/campanha só trocando
`config/frames.php` (molduras) e `config/site.php` (textos e imagem) — sem tocar em
nenhum outro arquivo do projeto.

## Cache-busting automático

Os links de `style.css`, `script.js`, das imagens das molduras e da imagem de destaque
(`hero_bg_image`) levam um `?v=<timestamp>`
gerado automaticamente a partir da data de modificação do arquivo (`config/helpers.php`).
Ou seja: depois de editar qualquer um desses arquivos, o navegador já busca a versão nova
sozinho — não precisa (e não deve) bumpar número de versão na mão em lugar nenhum.

## Contribuindo

Pull requests são bem-vindos. Se for mexer no comportamento/demonstração do projeto em
si (não numa customização pessoal sua), edite os arquivos `.example` — `config/frames.
example.php`, `config/site.example.php`, `img/frames.example/`,
`img/hero-bg.example.jpg` — já que os arquivos reais ficam fora do Git e um PR não
alcança eles. Pra apenas usar o projeto com sua própria campanha, você não precisa abrir
PR nenhum: segue os passos de "Configuração inicial" no topo deste README.

## Licença e uso das imagens

O código (PHP, JS, CSS) deste repositório é livre para reuso — fique à vontade pra
adaptar a ferramenta pra outra campanha ou projeto.
