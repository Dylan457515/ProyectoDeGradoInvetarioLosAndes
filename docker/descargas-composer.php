<?php

// GitHub sirve el mismo archivo fijado por Composer mediante su servidor de descargas.
$lock = json_decode(file_get_contents('composer.lock'), true, flags: JSON_THROW_ON_ERROR);
foreach (['packages', 'packages-dev'] as $grupo) {
    foreach ($lock[$grupo] as &$paquete) {
        if (isset($paquete['dist']['url'])) {
            $paquete['dist']['url'] = preg_replace(
                '~^https://api\.github\.com/repos/([^/]+/[^/]+)/zipball/([a-f0-9]{40})$~D',
                'https://codeload.github.com/$1/legacy.zip/$2',
                $paquete['dist']['url']
            );
        }
    }
    unset($paquete);
}
file_put_contents('composer.lock', json_encode($lock, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
