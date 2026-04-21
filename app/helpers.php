<?php
use Illuminate\Support\Facades\{
    File,
    Route
};

function isCode($file) {

    $mediaFiles = ['ico', 'mp4', 'mp3', 'avi', 'png','jpg', 'jpeg', 'gif', 'avif', 'zip', 'sqlite' ];

    if(strpos($file, ".") !== false) {
        $ext = pathinfo($file);
        // echo "<pre>";
        // return $ext['extension'];
        // print_r($ext['extension']);
        return !in_array($ext['extension'], $mediaFiles);
    } else {
        return false;
    }

}
function isFolder($name) {
    return strpos($name, '.') === false;
}
function isMedia($name) {
    return in_array(pathinfo($name, PATHINFO_EXTENSION),
    [ 'ico', 'mp4', 'mp3', 'avi', 'png','jpg', 'jpeg', 'gif', 'avif', 'svg', 'zip', 'sqlite' ]);
}
function hasImportContaining($filePath, $searchString) {

    if (!file_exists($filePath)) {
        return false;
    }
    $content = file_get_contents($filePath);

    // Match <link> tags for CSS
    preg_match_all('/<link[^>]+href=["\']([^"\']+)["\']/i', $content, $cssMatches);
    // Match <script> tags for JS
    preg_match_all('/<script[^>]+src=["\']([^"\']+)["\']/i', $content, $jsMatches);

    $imports = array_merge($cssMatches[1], $jsMatches[1]);
    foreach ( $imports as $import ) {
        if (strpos($import, $searchString) !== false) {
            return true;
        }
    }
    return false;

}

/**
 * Scan recursively to find folders containing specific files (e.g., index.html)
 */

function findHtmlDirectories($baseDir, $targetFiles = ['index.html'], $ignoreDirs = ['documentation', 'docs', 'doc', 'vendor'])
{
    $foundDirs = [];

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($baseDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );

    foreach ($iterator as $fileInfo) {
        if ($fileInfo->isDir()) {
            $dirName = $fileInfo->getFilename();

            // Ignore unwanted folders
            if (in_array(strtolower($dirName), $ignoreDirs)) {
                // Skip recursion into ignored directories
                $iterator->next();
                continue;
            }
            // Check if the directory contains any target file (e.g., index.html)
            foreach ($targetFiles as $target) {
                $targetPath = $fileInfo->getPathname() . DIRECTORY_SEPARATOR . $target;
                if (file_exists($targetPath)) {
                    $foundDirs[] = $fileInfo->getPathname();
                    break; // no need to check other target files
                }
            }
        }
    }

    return $foundDirs;
}


function moveTo($from, $to)
{
    $folders = File::directories($from);
    if(count($folders)) { // may include assets
        foreach ($folders as $folder) {
            if(in_array(basename($folder), ['assets','js','images','img','css', 'styles'])) {
                $projectPath = str_replace("/resources/views", "", $to);
                // logger("\nMoving -  $folder \n TO this location : \n $projectPath/public");
                File::moveDirectory($folder, "$projectPath/public/".basename($folder));
            }
        }
    }
    // dd($folders);
    // Ensure the destination exists
    if (!File::exists($to)) {
        File::makeDirectory($to, 0755, true);
    }

    // Get all files recursively
    $files = File::allFiles($from);

    foreach ($files as $file) {
        // Only move .html files
        if ($file->getExtension() === 'html') {
            // Preserve relative path
            $relativePath = str_replace($from, '', $file->getPath());
            $destinationDir = rtrim($to . '/' . ltrim($relativePath, '/\\'), '/\\');

            // Ensure destination subfolder exists
            if (!File::exists($destinationDir)) {
                File::makeDirectory($destinationDir, 0755, true);
            }

            // Move the file
            $destinationPath = $destinationDir . '/' . $file->getFilename();
            File::move($file->getPathname(), $destinationPath);

        }
    }

    return ['status' => true, 'message' => 'HTML files moved successfully.'];

}

function serializeViews($viewPath) {
    // logger("");
    // look up for main.blade.php || index.blade.php
    // logger($viewPath);
    $blades = File::allFiles($viewPath);
    // dd($blades);
    foreach ($blades as $file) {
        // dd($file->getPathname());
        splitHtmlTemplate($file, $viewPath);
    }
}


function splitHtmlTemplate($filePath, $viewPath)
{
    $html = File::get($filePath);
    $dom = new DOMDocument();
    libxml_use_internal_errors(true);
    $dom->loadHTML($html);
    libxml_clear_errors();

    $isIndex = in_array(basename($filePath), ['index.blade.php', 'main.blade.php']);

    if($isIndex) {
        $head   = $dom->getElementsByTagName('head')->item(0);
        $header = $dom->getElementsByTagName('header')->item(0);
        $footer = $dom->getElementsByTagName('footer')->item(0);
        // dd($head);
    }

    // Sometimes main or section can hold content
    $main    = $dom->getElementsByTagName('main')->item(0);
    $sections = $dom->getElementsByTagName('section');

    // $content = $main ?? $section; // fallback if only one exists

    File::ensureDirectoryExists($viewPath);
    if(!File::isDirectory("$viewPath/layouts")) {
        File::makeDirectory("$viewPath/layouts", 0777, true);
    }

    if (isset($head))    File::put("$viewPath/layouts/head.blade.php",    $dom->saveHTML($head));
    if (isset($header))  File::put("$viewPath/layouts/header.blade.php",  $dom->saveHTML($header));
    if (isset($footer))  File::put("$viewPath/layouts/footer.blade.php",  $dom->saveHTML($footer));

    if($isIndex) {

        $replacements = [
            'head'   => "@include('layouts.head')",
            'header' => "@include('layouts.header')",
            'footer' => "@include('layouts.footer')",
        ];

        foreach ($replacements as $tagName => $replacement) {
            $nodes = $dom->getElementsByTagName($tagName);
            foreach ($nodes as $node) {
                $includeNode = $dom->createTextNode($replacement);
                // Replace the old node with our new node
                $node->parentNode->replaceChild($includeNode, $node);
            }
        }

        $toReplace = [];
        foreach ($sections as $section) {
            $toReplace[] = $section;
        }

        if (count($toReplace)) {
            // Replace the first <section> with @yield('content')
            $first = array_shift($toReplace);
            $yieldNode = $dom->createTextNode("@yield('content')");
            $first->parentNode->replaceChild($yieldNode, $first);
            // Remove all the remaining <section> tags
            foreach ($toReplace as $section) {
                $section->parentNode->removeChild($section);
            }
        }

        File::put("$viewPath/layouts/default.blade.php", $dom->saveHTML());

    }

    $innerHTML = "@extends('layouts.default')\n@section('content')\n";

    if ($main) {
        // ✅ if a <main> tag exists, use it directly
        $innerHTML .= $dom->saveHTML($main);
    } elseif ($sections->length > 0) {
        // ✅ otherwise, concatenate all <section> tags
        foreach ($sections as $section) {
            $innerHTML .= $dom->saveHTML($section) . "\n";
        }
    }

    $innerHTML.= "\n@endsection";

    File::put($filePath, $innerHTML);


}

function getDbDetails($basePath, $dbName=false) {
    $envPath = "$basePath/.env";
    if (!file_exists($envPath)) {
        return null;
    }
    $envContent = file_get_contents($envPath);
    preg_match('/DB_CONNECTION=(.*)/', $envContent, $connection);
    preg_match('/DB_HOST=(.*)/', $envContent, $host);
    preg_match('/DB_PORT=(.*)/', $envContent, $port);
    preg_match('/DB_DATABASE=(.*)/', $envContent, $database);
    preg_match('/DB_USERNAME=(.*)/', $envContent, $username);
    preg_match('/DB_PASSWORD=(.*)/', $envContent, $password);
    if($dbName) {
        return trim($database[1] ?? '');
    }
    return [
        'connection' => trim($connection[1] ?? ''),
        'host' => trim($host[1] ?? ''),
        'port' => trim($port[1] ?? ''),
        'database' => trim($database[1] ?? ''),
        'username' => trim($username[1] ?? ''),
        'password' => trim($password[1] ?? ''),
    ];

}

function deleteFolder($folder) {
    if (!is_dir($folder)) return false; // Check if folder exists
    foreach (scandir($folder) as $item) {
        if ($item == '.' || $item == '..') continue; // Skip special directories

        $path = $folder . DIRECTORY_SEPARATOR . $item;

        if (is_dir($path)) {
            if($item==='.git') {
                File::deleteDirectory($item);
                continue;
            }
            deleteFolder($path); // Recursively delete subfolder
        } else {
            unlink($path); // Delete file
        }
    }

    return rmdir($folder); // Finally, remove the empty folder
}

function extractColumns($migration)
{
    preg_match_all("/\\\$table->\w+\('([^']+)'\\)/", $migration, $matches);
    $columns = $matches[1];

    if(str_contains($migration,'$table->id()'))
        array_unshift($columns,'id');

    if(str_contains($migration,'$table->rememberToken()'))
        $columns[] = 'remember_token';

    if(str_contains($migration,'$table->timestamps()')){
        $columns[]='created_at';
        $columns[]='updated_at';
    }

    return $columns;
}
