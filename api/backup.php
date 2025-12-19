<?php
session_start();

// Authentication check
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    die("Acceso no autorizado");
}

require_once '../db.php';

try {
    // 1. Generate SQL Dump (PHP-based export for reliability in different hosting environments)
    $tables = [];
    $result = $pdo->query("SHOW TABLES");
    while ($row = $result->fetch(PDO::FETCH_NUM)) {
        $tables[] = $row[0];
    }

    $sqlDump = "-- MiDanza Database Backup\n";
    $sqlDump .= "-- Generated: " . date('Y-m-d H:i:s') . "\n\n";

    foreach ($tables as $table) {
        // Drop table if exists
        $sqlDump .= "DROP TABLE IF EXISTS `$table`;\n";
        
        // Create table
        $res = $pdo->query("SHOW CREATE TABLE `$table`")->fetch(PDO::FETCH_ASSOC);
        $sqlDump .= $res['Create Table'] . ";\n\n";

        // Table data
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) > 0) {
            $sqlDump .= "INSERT INTO `$table` VALUES ";
            $values = [];
            foreach ($rows as $row) {
                $escaped_values = array_map(function($val) use ($pdo) {
                    if ($val === null) return "NULL";
                    return $pdo->quote($val);
                }, $row);
                $values[] = "(" . implode(", ", $escaped_values) . ")";
            }
            $sqlDump .= implode(", ", $values) . ";\n\n";
        }
    }

    // 2. Create ZIP archive
    $zip = new ZipArchive();
    $zipName = 'backup_' . date('Y-m-d_H-i-s') . '.zip';
    $zipPath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . $zipName;

    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        throw new Exception("No se pudo crear el archivo ZIP");
    }

    // Add SQL dump to ZIP
    $zip->addFromString('database_backup.sql', $sqlDump);

    // Add uploads directory to ZIP
    $uploadsPath = realpath('../uploads');
    if ($uploadsPath && is_dir($uploadsPath)) {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploadsPath),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $name => $file) {
            if (!$file->isDir()) {
                $filePath = $file->getRealPath();
                $relativePath = 'uploads/' . substr($filePath, strlen($uploadsPath) + 1);
                $zip->addFile($filePath, $relativePath);
            }
        }
    }

    $zip->close();

    // 3. Serve the file
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $zipName . '"');
    header('Content-Length: ' . filesize($zipPath));
    header('Pragma: no-cache');
    header('Expires: 0');
    
    // Output file content
    readfile($zipPath);

    // Clean up
    unlink($zipPath);
    exit;

} catch (Exception $e) {
    error_log("Backup failed: " . $e->getMessage());
    http_response_code(500);
    die("Error al generar el backup: " . $e->getMessage());
}
?>
