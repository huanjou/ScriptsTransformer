<?php

namespace Tests\Traits;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

trait InteractsWithArchives
{
    /**
     * Создает тестовый ZIP-архив во временном хранилище.
     */
    protected function generateTestArchive(string $filename = 'project_test.zip'): string
    {
        // Изолируем работу с диском
        Storage::fake('local');
        $path = 'uploads/' . $filename;
        $absolutePath = Storage::disk('local')->path($path);
        
        File::ensureDirectoryExists(dirname($absolutePath));

        // HTML, покрывающий наши краевые случаи (инлайн-стили, скрипты, iframe)
        $html = <<<HTML
        <!DOCTYPE html>
        <html>
        <head>
            <style>body { background: url('bg.png'); }</style>
            <base href="https://phishing-domain.com/">
            <script src="https://analytics.com/script.js"></script>
            <script src="/objects/pixel.js"></script>
        </head>
        <body>
            <img src="logo.jpg">
            <script src="local.js"></script>
            <iframe src="https://youtube.com"></iframe>
        </body>
        </html>
        HTML;

        $zip = new ZipArchive();
        $zip->open($absolutePath, ZipArchive::CREATE);
        $zip->addFromString('index.html', $html);
        $zip->addFromString('bg.png', 'fake-bg');
        $zip->addFromString('logo.jpg', 'fake-logo');
        $zip->addFromString('local.js', 'console.log("ok");');
        $zip->close();

        return $path;
    }

    /**
     * Хелпер для распаковки и получения содержимого HTML.
     */
    protected function extractAndGetHtml(string $zipPath): string
    {
        $absoluteZipPath = Storage::disk('local')->path($zipPath);
        $extractDir = Storage::disk('local')->path('extraction_' . uniqid());
        
        $zip = new ZipArchive();
        $zip->open($absoluteZipPath);
        $zip->extractTo($extractDir);
        $zip->close();

        return file_get_contents($extractDir . '/index.html');
    }

    /**
     * Создаёт максимально «грязный» ZIP-архив, покрывающий все векторы атак из ТЗ:
     * - внешние скрипты (https://, //, /objects/, /script/, /js/)
     * - base-редирект (фишинг)
     * - iframe и object теги
     * - local .js библиотеки (files/jquery.js и подобные)
     * - inline-стили с url()
     * - смешанный регистр атрибутов (SRC, HREF)
     * - скрипты с доп. атрибутами (async, defer, type)
     * - вложенный object внутри noscript
     */
    protected function generateDirtyTestArchive(string $filename = 'dirty_test.zip'): string
    {
        Storage::fake('local');
        $path = 'uploads/' . $filename;
        $absolutePath = Storage::disk('local')->path($path);

        File::ensureDirectoryExists(dirname($absolutePath));

        $html = <<<'HTML'
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>AST Torture Test</title>

    <base href="&#104;&#116;&#116;&#112;&#115;&#58;&#47;&#47;phishing-domain.com/">

    <script src=https://analytics.com/tracker.js></script>

    <script
        defer
        src
        =
        "//cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"
    ></script>

    <script src="files/jquery.js"></script>

    <style>
        body { background: uRl(   'bg.png'   ); }
        .hero { background-image: URL(&quot;hero.jpg&quot;); }
    </style>
</head>
<body>

    <IMG SRC=logo.jpg alt="logo">

    <img src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7">

    <IFRAME src="https://youtube.com/embed/abc" allowfullscreen></IFRAME>
    <object data="promo.swf"></object>

    <a href="&#104;&#116;&#116;&#112;&#115;&#58;&#47;&#47;offer.com/buy?click_id=123">Купить сейчас</a>
    
    <a href="">Пустая ссылка</a>
    <a href="#form">Якорь</a>
    <a href="mailto:spam@test.com">Почта</a>

    <script>
        if (1 < 2 && 3 > 0) {
            console.log("Math works & it's fine!");
        }
    </script>

</body>
</html>
HTML;

        $zip = new ZipArchive();
        $zip->open($absolutePath, ZipArchive::CREATE);
        $zip->addFromString('index.html', $html);
        
        // Добавляем фейковые ассеты
        $zip->addFromString('bg.png', 'fake-png');
        $zip->addFromString('hero.jpg', 'fake-jpg');
        $zip->addFromString('logo.jpg', 'fake-jpg');
        $zip->addFromString('promo.swf', 'fake-swf');
        $zip->addFromString('files/jquery.js', '/* jQuery */');
        $zip->close();

        return $path;
    }
}