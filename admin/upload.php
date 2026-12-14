<?php
session_start();
require_once("conn.php");

$success = "";
$error = "";

/* =========================
   UPLOAD HANDLER
========================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = $_POST['title'];
    $theme = $_POST['theme'] ?? NULL;
    $newspaper = $_POST['newspaper'] ?? NULL;
    $date = $_POST['date'];
    $author = $_POST['author'] ?? NULL;

    $uploadDir = "uploads/";

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $savedFiles = [];

    if (!empty($_FILES['files']['name'][0])) {

        foreach ($_FILES['files']['name'] as $i => $name) {

            $tmp = $_FILES['files']['tmp_name'][$i];

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));

            /* ALLOWED FILES */
            $allowed = ['jpg','jpeg','png','pdf','webp'];

            if (!in_array($ext, $allowed)) {
                continue;
            }

            $newName = uniqid() . "." . $ext;

            $path = $uploadDir . $newName;

            if (move_uploaded_file($tmp, $path)) {
                $savedFiles[] = $newName;
            }
        }

        if (count($savedFiles) > 0) {

            $fileString = implode(",", $savedFiles);

            $stmt = $conn->prepare("INSERT INTO uploads 
            (title, theme, newspaper, upload_date, file_path, author)
            VALUES (?, ?, ?, ?, ?, ?)");

            $stmt->bind_param(
                "ssssss",
                $title,
                $theme,
                $newspaper,
                $date,
                $fileString,
                $author
            );

            $stmt->execute();

            $success = "Document uploaded successfully!";

        } else {

            $error = "Only JPG, PNG, WEBP and PDF files are allowed!";

        }

    } else {

        $error = "Please select files!";

    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Upload Documents</title>

<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

:root{
    --primary:#003871;
    --primary-dark:#002b59;
    --bg:#f4f7fb;
}

*{
    box-sizing:border-box;
    font-family:'Poppins', sans-serif;
}

body{
    margin:0;
    background:var(--bg);
    padding:18px;
}

/* =========================
   PAGE HEADER
========================= */

.page-header{
    margin-bottom:15px;
}

.page-title{
    font-size:28px;
    font-weight:700;
    color:var(--primary);
    margin-bottom:3px;
}

.page-sub{
    color:#666;
    font-size:13px;
}

/* =========================
   MAIN CARD
========================= */

.upload-card{
    background:white;
    border-radius:18px;
    padding:22px;
    box-shadow:0 5px 20px rgba(0,0,0,0.06);
}

/* =========================
   ALERTS
========================= */

.alert{
    padding:12px 15px;
    border-radius:12px;
    margin-bottom:15px;
    font-size:14px;
    font-weight:500;
}

.alert-success{
    background:#e9f9ef;
    color:#1f8b4d;
    border:1px solid #b7e4c7;
}

.alert-danger{
    background:#fff0f0;
    color:#cc3333;
    border:1px solid #f5c2c2;
}

/* =========================
   FORM
========================= */

.form-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:16px;
}

.full-width{
    grid-column:1 / -1;
}

.form-group label{
    display:block;
    margin-bottom:6px;
    font-weight:600;
    color:#333;
    font-size:13px;
}

.form-control{
    width:100%;
    height:46px;
    border:1px solid #d8dee8;
    border-radius:12px;
    padding:0 14px;
    font-size:14px;
    background:white;
}

.form-control:focus{
    outline:none;
    border-color:var(--primary);
    box-shadow:0 0 0 3px rgba(0,56,113,0.08);
}

/* =========================
   FILE BOX
========================= */

.file-upload{
    border:2px dashed #cdd6e1;
    border-radius:14px;
    padding:18px;
    text-align:center;
    background:#f9fbfd;
    transition:0.3s;
}

.file-upload-icon{
    font-size:30px;
    margin-bottom:5px;
}

.file-upload-title{
    font-weight:600;
    font-size:14px;
    margin-bottom:4px;
}

.file-upload-sub{
    color:#777;
    font-size:12px;
    margin-bottom:12px;
}

.file-input{
    width:100%;
    padding:10px;
    border:1px solid #d8dee8;
    border-radius:10px;
    background:white;
}

/* =========================
   BUTTON
========================= */

.submit-btn{
    background:var(--primary);
    color:white;
    border:none;
    height:48px;
    padding:0 24px;
    border-radius:12px;
    font-size:14px;
    font-weight:600;
    cursor:pointer;
    transition:0.2s;
}

.submit-btn:hover{
    background:var(--primary-dark);
}

/* =========================
   SELECT2
========================= */

.select2-container{
    width:100% !important;
}

.select2-container .select2-selection--single{
    height:46px !important;
    border-radius:12px !important;
    border:1px solid #d8dee8 !important;
}

.select2-container--default .select2-selection--single .select2-selection__rendered{
    line-height:46px !important;
    padding-left:14px !important;
    font-size:14px;
}

.select2-container--default .select2-selection--single .select2-selection__arrow{
    height:46px !important;
}

/* =========================
   MOBILE
========================= */

@media(max-width:768px){

    body{
        padding:12px;
    }

    .form-grid{
        grid-template-columns:1fr;
    }

    .upload-card{
        padding:18px;
    }

}

</style>

</head>

<body>

<!-- PAGE HEADER -->
<div class="page-header">

    <div class="page-title">
        📤 Upload Documents
    </div>

    <div class="page-sub">
        Upload newspaper cuttings, PDFs and digital archives
    </div>

</div>

<!-- MAIN CARD -->
<div class="upload-card">

    <!-- SUCCESS -->
    <?php if($success): ?>

        <div class="alert alert-success">
            ✅ <?= $success ?>
        </div>

    <?php endif; ?>

    <!-- ERROR -->
    <?php if($error): ?>

        <div class="alert alert-danger">
            ❌ <?= $error ?>
        </div>

    <?php endif; ?>

    <!-- FORM -->
    <form method="POST" enctype="multipart/form-data">

        <div class="form-grid">

            <!-- TITLE -->
            <div class="form-group full-width">

                <label>Document Title</label>

                <input 
                    type="text"
                    name="title"
                    class="form-control"
                    placeholder="Enter document title..."
                    required
                >

            </div>

            <!-- AUTHOR -->
            <div class="form-group full-width">

                <label>Author (Optional)</label>

                <input 
                    type="text"
                    name="author"
                    class="form-control"
                    placeholder="Enter author name..."
                >

            </div>

            <!-- THEME -->
            <div class="form-group">

                <label>Theme</label>

                <select name="theme" id="theme">

                    <option value="">Select Theme</option>

                    <option>Aged People</option>
                    <option>Agriculture</option>
                    <option>Abortion</option>
                    <option>Business & Trade</option>
                    <option>Child Marriage</option>
                    <option>Child Abuse</option>
                    <option>Child Labor</option>
                    <option>Constitution</option>
                    <option>Conservation</option>
                    <option>Corruption</option>
                    <option>Human Rights</option>
                    <option>Health</option>
                    <option>Women</option>
                    <option>Security</option>
                    <option>Environment</option>

                </select>

            </div>

            <!-- NEWSPAPER -->
            <div class="form-group">

                <label>Newspaper</label>

                <select name="newspaper" id="newspaper">

                    <option value="">Select Newspaper</option>

                    <option>Kantipur</option>
                    <option>Nagarik</option>
                    <option>Gorkhapatra</option>
                    <option>Kathmandu Post</option>
                    <option>Himalayan Times</option>

                </select>

            </div>

            <!-- DATE -->
            <div class="form-group full-width">

                <label>Upload Date</label>

                <input 
                    type="date"
                    name="date"
                    class="form-control"
                    required
                >

            </div>

            <!-- FILE -->
            <div class="form-group full-width">

                <label>Upload Files</label>

                <div class="file-upload">

                    <div class="file-upload-icon">
                        📁
                    </div>

                    <div class="file-upload-title">
                        Drag & Drop Files Here
                    </div>

                    <div class="file-upload-sub">
                        Allowed: JPG, PNG, WEBP & PDF
                    </div>

                    <input 
                        type="file"
                        name="files[]"
                        class="file-input"
                        multiple
                        accept=".jpg,.jpeg,.png,.pdf,.webp"
                        required
                    >

                </div>

            </div>

            <!-- BUTTON -->
            <div class="form-group full-width">

                <button type="submit" class="submit-btn">
                    Upload Document
                </button>

            </div>

        </div>

    </form>

</div>

<!-- SELECT2 -->
<script>

$(document).ready(function(){

    $('#theme').select2({
        placeholder: "Select Theme",
        allowClear: true,
        width:'100%'
    });

    $('#newspaper').select2({
        placeholder: "Select Newspaper",
        allowClear: true,
        width:'100%'
    });

});

</script>

<!-- DRAG & DROP -->
<script>

const uploadBox = document.querySelector('.file-upload');

const fileInput = document.querySelector('.file-input');

uploadBox.addEventListener('dragover', (e) => {

    e.preventDefault();

    uploadBox.style.borderColor = '#003871';

    uploadBox.style.background = '#eef5ff';

});

uploadBox.addEventListener('dragleave', () => {

    uploadBox.style.borderColor = '#cdd6e1';

    uploadBox.style.background = '#f9fbfd';

});

uploadBox.addEventListener('drop', (e) => {

    e.preventDefault();

    uploadBox.style.borderColor = '#cdd6e1';

    uploadBox.style.background = '#f9fbfd';

    fileInput.files = e.dataTransfer.files;

});

</script>

</body>
</html>