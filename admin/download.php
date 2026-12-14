<?php
require_once("../conn.php");

$id = intval($_GET['id']);

$result = $conn->query("SELECT file_path FROM uploads WHERE id=$id");
$row = $result->fetch_assoc();

if (!$row) die("No file");

$files = explode(",", $row['file_path']);

$zip = new ZipArchive();
$zipName = "download_$id.zip";

if ($zip->open($zipName, ZipArchive::CREATE) === TRUE) {

    foreach ($files as $file) {
        $file = trim($file);
        $path = "../uploads/" . $file;

        if (file_exists($path)) {
            $zip->addFile($path, $file);
        }
    }

    $zip->close();

    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="'.$zipName.'"');
    readfile($zipName);

    unlink($zipName);
}
?>