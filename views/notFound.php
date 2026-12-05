<?php

function render_not_found(array $db, array $content): string {
    $head = render_head(t('notfound.title'), t('notfound.desc'), false);
    $header = render_header('urunler', $content['contact']);
    $footer = render_footer($content['contact'], $db['categories']);
    $htmlAttrs = html_attrs();
    $heading = th('notfound.heading');
    $crumbHome = th('crumb.home');
    $homeHref = h(lurl('/'));
    $productsHref = h(lurl('/urunler'));
    $text = th('notfound.text');
    $cta = th('notfound.cta');

    return <<<HTML
<!DOCTYPE html>
<html {$htmlAttrs}>
<head>
{$head}
</head>
<body>

{$header}

<div class="page-header">
  <div class="container">
    <h1>{$heading}</h1>
    <div class="crumbs"><a href="{$homeHref}">{$crumbHome}</a> / {$heading}</div>
  </div>
</div>

<section class="section">
  <div class="container" style="text-align:center;">
    <p style="color:var(--text-light);margin-bottom:24px;">{$text}</p>
    <a href="{$productsHref}" class="btn btn-primary">{$cta}</a>
  </div>
</section>

{$footer}
</body>
</html>
HTML;
}
