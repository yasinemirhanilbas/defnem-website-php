<?php

function render_katalog_page(array $db, array $content): string {
    $contact = $content['contact'];

    $head = render_head(t('catalog.title'), t('catalog.desc'));
    $header = render_header('urunler', $contact);
    $footer = render_footer($contact, $db['categories']);
    $htmlAttrs = html_attrs();
    $heading = th('catalog.heading');
    $crumbHome = th('crumb.home');
    $homeHref = h(lurl('/'));
    $intro = th('catalog.intro');
    $download = th('catalog.download');
    $frameTitle = th('catalog.frameTitle');
    $mobileText = th('catalog.mobileText');
    $viewCatalog = th('catalog.view');

    return <<<HTML
<!DOCTYPE html>
<html {$htmlAttrs}>
<head>
{$head}
<style>
  .pdf-viewer-wrap { padding: 20px 0 60px; }
  .pdf-toolbar {
    display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;
    margin-bottom: 16px;
  }
  .pdf-frame {
    width: 100%;
    height: 82vh;
    min-height: 520px;
    border: 1px solid rgba(46,32,40,.12);
    border-radius: var(--radius-sm);
    background: #f2f2f2;
  }
  /* Mobil tarayıcılar (özellikle iOS Safari) iframe içine gömülü PDF'lerde sayfa
     geçişi/yakınlaştırma sunmuyor, sadece ilk sayfanın statik görüntüsünü gösteriyor.
     Bu yüzden mobilde iframe yerine PDF'i doğrudan açan, telefonun kendi tam özellikli
     PDF görüntüleyicisini devreye sokan büyük bir buton gösteriyoruz. */
  .pdf-mobile-cta { display: none; }
  @media (max-width: 860px) {
    .pdf-frame { display: none; }
    .pdf-mobile-cta {
      display: flex; flex-direction: column; align-items: center; text-align: center; gap: 16px;
      padding: 48px 24px; border: 1.5px dashed rgba(46,32,40,.2); border-radius: var(--radius);
      background: var(--cream-alt);
    }
    .pdf-mobile-cta .icon { font-size: 40px; }
  }
</style>
</head>
<body>

{$header}

<div class="page-header">
  <div class="container">
    <h1>{$heading}</h1>
    <div class="crumbs"><a href="{$homeHref}">{$crumbHome}</a> / {$heading}</div>
  </div>
</div>

<section class="section pdf-viewer-wrap">
  <div class="container">
    <div class="pdf-toolbar">
      <p style="margin:0;color:var(--text-light);">{$intro}</p>
      <a href="/assets/pdf/defnem-katalog.pdf" download class="btn btn-outline btn-sm">{$download}</a>
    </div>
    <iframe class="pdf-frame" src="/assets/pdf/defnem-katalog.pdf#navpanes=0&view=Fit" title="{$frameTitle}"></iframe>
    <div class="pdf-mobile-cta">
      <span class="icon">📄</span>
      <p style="margin:0;color:var(--text-light);">{$mobileText}</p>
      <a href="/assets/pdf/defnem-katalog.pdf" target="_blank" rel="noopener" class="btn btn-primary">{$viewCatalog}</a>
    </div>
  </div>
</section>

{$footer}
</body>
</html>
HTML;
}
