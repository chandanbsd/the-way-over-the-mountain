<?php

it('defines every design token from the design doc', function (string $token) {
    $css = file_get_contents(dirname(__DIR__, 2).'/resources/css/app.css');

    expect($css)->toContain($token.':');
})->with([
    '--color-paper', '--color-vellum', '--color-paper-deep', '--color-ink', '--color-ink-soft',
    '--color-contour', '--color-trail', '--color-water', '--color-water-text', '--color-olive',
    '--color-olive-text', '--color-moss', '--color-woodland', '--color-sand', '--color-mist',
    '--font-display', '--font-reading', '--font-data', '--shadow-stamp',
]);
