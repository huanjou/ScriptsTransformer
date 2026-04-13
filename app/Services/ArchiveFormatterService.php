<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Log;
use App\Enums\ProjectStatus;

class ArchiveFormatterService
{
    private const MIN_FREE_SPACE = 50 * 1024 * 1024; // 50MB
    public function process(Project $project): string
    {
        $originalPath = $project->storage_path;

        if (!Storage::exists($originalPath)) {
            throw new \Exception("Оригинальный архив не найден: {$originalPath}");
        }

        $this->checkFreeSpace();

        $absoluteOriginalPath = Storage::path($originalPath);
        $directory = dirname($originalPath);
        $filename = basename($originalPath);
        $processedPath = $directory . '/processed_' . $filename;

        #Создаем временную директорию внутри storage/app/temp для изоляции
        $tempBasePath = 'temp/processing_' . $project->id . '_' . uniqid();
        Storage::makeDirectory($tempBasePath);
        $tempDir = Storage::path($tempBasePath);

        try {
            // 1. Распаковываем
            Log::debug('archive_unzipping_started', ['path' => $absoluteOriginalPath, 'tempDir' => $tempDir]);
            $zip = new \ZipArchive();
            if ($zip->open($absoluteOriginalPath) !== true) {
                throw new \Exception("Не удалось открыть архив: {$absoluteOriginalPath}");
            }
            $zip->extractTo($tempDir);
            $zip->close();
            Log::debug('archive_unzipping_completed');

            // 2. Создаем Files/
            $filesDir = $tempDir . '/Files';
            mkdir($filesDir);

            foreach (new \FilesystemIterator($tempDir) as $item) {
                $name = $item->getFilename();
                if ($name === 'Files' || $name === 'index.html') {
                    continue;
                }
                rename($item->getPathname(), $filesDir . '/' . $name);
            }

            // 3. Трансформируем AST дерева index.html
            $indexFile = $tempDir . '/index.html';
            if (file_exists($indexFile)) {
                Log::debug('ast_parsing_started');
                $this->transformHtmlAst($indexFile);
                Log::debug('ast_parsing_completed');
            } else {
                Log::warning('ast_parsing_skipped_no_index_html');
            }

            // 4. Упаковываем обратно
            $absoluteProcessedPath = Storage::path($processedPath);
            if (!is_dir(dirname($absoluteProcessedPath))) {
                mkdir(dirname($absoluteProcessedPath), 0755, true);
            }

            $outputZip = new \ZipArchive();
            if ($outputZip->open($absoluteProcessedPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \Exception("Не удалось создать выходной архив: {$absoluteProcessedPath}");
            }

            Log::debug('final_archive_creation_started', ['out' => $processedPath]);
            $this->addDirToZip($outputZip, $tempDir, '');
            $outputZip->close();
            Log::debug('final_archive_creation_completed');

        } catch (\Exception $e) {
            Log::error('archive_processing_critical_error: ' . $e->getMessage());
            throw $e;
        } finally {
            $this->deleteDirectory($tempDir);
            Storage::deleteDirectory($tempBasePath);
        }

        return $processedPath;
    }

    /**
     * Парсит HTML в DOM, применяет бизнес-правила через XPath и сохраняет результат.
     * Неуязвим для обхода через HTML-entities, отсутствие кавычек и мультилайн.
     */
    private function transformHtmlAst(string $filePath): void
    {
        $content = file_get_contents($filePath);

        // Хак для корректной работы DOMDocument с UTF-8 в PHP
        $content = mb_convert_encoding($content, 'HTML-ENTITIES', 'UTF-8');

        $dom = new DOMDocument();
        
        // Отключаем ошибки парсинга неидеального HTML5
        libxml_use_internal_errors(true);
        // Загружаем HTML без добавления неявных <html><body> тегов (если их не было)
        $dom->loadHTML($content, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // 1. Удаляем запрещенные теги целиком (iframe, object, base)
        $blockedNodes = $xpath->query('//iframe | //object | //base');
        foreach ($blockedNodes as $node) {
            $node->parentNode->removeChild($node);
        }

        // 2. Удаляем внешние скрипты, но сохраняем инлайн и локальные
        $scripts = $xpath->query('//script[@src]');
        foreach ($scripts as $script) {
            $src = $script->getAttribute('src');
            if ($this->isExternalUrl($src) || str_starts_with($src, '/')) {
                $script->parentNode->removeChild($script);
            }
        }

        // 3. Заменяем внешние ссылки в тегах <a>
        $links = $xpath->query('//a[@href]');
        foreach ($links as $link) {
            $href = $link->getAttribute('href');
            if ($this->isExternalUrl($href)) {
                $link->setAttribute('href', '{{link}}');
            }
        }

        // 4. Переписываем пути локальных ресурсов (добавляем Files/)
        // Ищем все элементы с атрибутами src, href, action или data
        $resourceNodes = $xpath->query('//*[@src or @href or @action or @data]');
        $targetAttributes = ['src', 'href', 'action', 'data'];

        foreach ($resourceNodes as $node) {
            foreach ($targetAttributes as $attr) {
                if (!$node->hasAttribute($attr)) {
                    continue;
                }

                $value = $node->getAttribute($attr);

                if ($this->shouldRewriteToLocal($value)) {
                    // Убираем возможный ведущий слэш, чтобы не получилось Files//image.jpg
                    $cleanValue = ltrim($value, '/');
                    $node->setAttribute($attr, 'Files/' . $cleanValue);
                }
            }
        }

        // 5. Обработка url() в CSS (инлайн-стили и теги <style>)
        // Так как CSS — это не HTML, тут мы локально применяем безопасную регулярку
        $styledNodes = $xpath->query('//*[@style]');
        foreach ($styledNodes as $node) {
            $style = $node->getAttribute('style');
            $node->setAttribute('style', $this->rewriteCssUrls($style));
        }

        $styleTags = $xpath->query('//style');
        foreach ($styleTags as $tag) {
            $tag->nodeValue = $this->rewriteCssUrls($tag->nodeValue);
        }

        // Декодируем сущности обратно в UTF-8 перед сохранением
       
        $processedHtml = html_entity_decode($dom->saveHTML(), ENT_QUOTES | ENT_XML1, 'UTF-8');
        $processedHtml = str_replace('%7B%7Blink%7D%7D', '{{link}}', $processedHtml);
        file_put_contents($filePath, $processedHtml);
    }

    /**
     * Проверяет, является ли ссылка внешней (http://, https://, //)
     */
    private function isExternalUrl(string $url): bool
    {
        return preg_match('/^(https?:)?\/\//i', ltrim($url)) === 1;
    }

    /**
     * Определяет, нужно ли подставлять префикс Files/ к пути.
     */
    private function shouldRewriteToLocal(string $path): bool
    {
        $path = trim($path);
        
        if ($path === '' || $path === '{{link}}') return false;
        if (str_starts_with($path, '#')) return false; // Якоря
        
        $lowerPath = strtolower($path);
        
        // Игнорируем специфицированные браузерные схемы
        if (str_starts_with($lowerPath, 'data:')) return false;
        if (str_starts_with($lowerPath, 'mailto:')) return false;
        if (str_starts_with($lowerPath, 'tel:')) return false;
        if (str_starts_with($lowerPath, 'javascript:')) return false;

        if ($this->isExternalUrl($path)) return false; // Внешние ресурсы

        return true;
    }

    /**
     * Безопасная регулярка только для значений CSS url()
     */
    private function rewriteCssUrls(string $css): string
    {
        // 1. Принудительно декодируем сущности (&quot; превратится в ")
        $css = html_entity_decode($css, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // 2. Ищем пути, игнорируя внешние ссылки и data-uri
        return preg_replace_callback(
            '/\burl\(\s*(["\']?)(?!https?:\/\/|\/\/|\/|data:)([^"\')\s]+)\1\s*\)/i',
            function (array $matches) {
                // Извлекаем чистый путь без мусора и слэшей
                $path = ltrim($matches[2], '/');
                
                // 3. Нормализуем: всегда оборачиваем в одинарные кавычки
                return "url('Files/{$path}')";
            },
            $css
        );
    }

    // ... остальной код (addDirToZip, deleteDirectory) оставляем без изменений ...
    private function addDirToZip(\ZipArchive $zip, string $dirPath, string $zipPrefix): void
    {
        foreach (new \FilesystemIterator($dirPath) as $item) {
            $localName = $zipPrefix !== '' ? $zipPrefix . '/' . $item->getFilename() : $item->getFilename();

            if ($item->isDir()) {
                $zip->addEmptyDir($localName);
                $this->addDirToZip($zip, $item->getPathname(), $localName);
            } else {
                $zip->addFile($item->getPathname(), $localName);
            }
        }
    }

    private function deleteDirectory(string $dir): void
    {
        if (!is_dir($dir)) return;
        foreach (new \FilesystemIterator($dir) as $item) {
            $item->isDir() ? $this->deleteDirectory($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($dir);
    }

    private function checkFreeSpace(): void
    {
        // Базовая проверка свободного места перед началом работы
        $freeSpace = @disk_free_space(storage_path());
        if ($freeSpace !== false && $freeSpace < self::MIN_FREE_SPACE) {
            throw new \Exception("Недостаточно места на диске для обработки: осталось " . round($freeSpace / 1024 / 1024, 2) . "MB");
        }
    }
}