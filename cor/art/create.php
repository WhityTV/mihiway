<?php

require_once __DIR__ . '/../lan/lan.php';
require_once __DIR__ . '/../inc/header.php';

class Create extends Lan {
    public function __construct() {
    parent::__construct();
    }
}

$create = new Create();

mihiway_handle_syslang_post($create);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['userId'])) {
    header('Location: ../log/login.php');
    exit;
}

$allowedCategories = [
    'electronic_and_tech', 'books', 'movies_series_music_games', 'home_garden_diy',
    'toys', 'clothes_shoes', 'accessories_watches', 'sport', 'vehicles', 'other',
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['articel_name'], $_POST['articel_cat'], $_POST['articel_price'])) {
    $articelName = trim($_POST['articel_name']);
    $articelCat = trim($_POST['articel_cat']);
    $articelPrice = trim($_POST['articel_price']);
    $brand = trim($_POST['brand'] ?? '');
    $colour = trim($_POST['colour'] ?? '');
    $material = trim($_POST['material'] ?? '');
    $size = trim($_POST['size'] ?? '');
    $articelDesc = trim($_POST['articel_desc'] ?? '');

    if ($articelName === '' || $articelCat === '' || $articelPrice === '') {
        $errors[] = $create->getLan('fill_all_fields');
    }

    if ($articelCat !== '' && !in_array($articelCat, $allowedCategories, true)) {
        $errors[] = $create->getLan('invalid_category');
    }

    if ($articelPrice !== '' && (!is_numeric($articelPrice) || (float) $articelPrice < 0)) {
        $errors[] = $create->getLan('invalid_price');
    }

    // Media was already uploaded to uploads/tmp/ (see upload_media.php); the form only submits the tokens, in the order the seller arranged them.
    // Tokens not known to this session are ignored, so no one can claim someone else's temp file.
    $pendingMedia = $_SESSION['pending_media'] ?? [];
    $mediaFiles = [];
    foreach ($_POST['media_order'] ?? [] as $token) {
        if (isset($pendingMedia[$token])) {
            $mediaFiles[] = $pendingMedia[$token];
        }
    }

    if (empty($mediaFiles)) {
        $errors[] = $create->getLan('no_media');
    }

    if (empty($errors)) {
        $usrId = (int) $_SESSION['userId'];
        $descSql = $articelDesc === '' ? 'NULL' : "'" . $create->esc($articelDesc) . "'";
        $brandSql = $brand === '' ? 'NULL' : "'" . $create->esc($brand) . "'";
        $colourSql = $colour === '' ? 'NULL' : "'" . $create->esc($colour) . "'";
        $materialSql = $material === '' ? 'NULL' : "'" . $create->esc($material) . "'";
        $sizeSql = $size === '' ? 'NULL' : "'" . $create->esc($size) . "'";

        // Article Name, Category and Price are mandatory fields (can't be empty).
        $sql = "INSERT INTO al_art (usr_id, articel_name, articel_cat, articel_price, articel_desc, brand, colour, material, size)
                VALUES ({$usrId}, '{$create->esc($articelName)}', '{$create->esc($articelCat)}', '{$create->esc($articelPrice)}', {$descSql}, {$brandSql}, {$colourSql}, {$materialSql}, {$sizeSql});";
        $insertResult = $create->qry($sql);

        // qry() returns a mysqli_result for SELECT but true for INSERT, so !== false is the only reliable failure signal.
        if ($insertResult !== false) {
            $artId = $create->getLastInsertId();
            $uploadDir = __DIR__ . '/../../uploads/articles/';
            $tmpDir = __DIR__ . '/../../uploads/tmp/';

            // Move each file out of the temp directory onto its final name and save it.
            // '$mediaFiles' holds images and videos in the order the seller arranged them.
            foreach ($mediaFiles as $index => $file) {
                $position = $index + 1;
                $fileName = $artId . '_' . $position . '.' . $file['ext'];
                if (rename($tmpDir . $file['file'], $uploadDir . $fileName)) {
                    $relativePath = 'articles/' . $fileName;
                    $create->qry("INSERT INTO al_art_img (art_id, media_type, img_path, position) VALUES ({$artId}, '{$file['media_type']}', '{$create->esc($relativePath)}', {$position});");
                }
            }

            // Anything still left in the session was uploaded but then removed by the seller.
            foreach ($pendingMedia as $leftover) {
                $leftoverPath = $tmpDir . $leftover['file'];
                if (is_file($leftoverPath)) {
                    unlink($leftoverPath);
                }
            }
            unset($_SESSION['pending_media']);

            header('Location: seller_dash.php');
            exit;
        } else {
            $errors[] = $create->getLan('create_failed');
        }
    }
}

// The session is the source of truth for uploaded media: 
// rendering the gallery from it means a validation error doesn't lose the uploads and what the seller sees matches what counts toward the upload limits.
$pendingForJs = [];
foreach ($_SESSION['pending_media'] ?? [] as $token => $item) {
    $pendingForJs[] = [
        'token' => $token,
        'mediaType' => $item['media_type'],
        'file' => $item['file'],
    ];
}
?>
<!DOCTYPE html>
<html>
    <head>
        <?php mihiway_render_favicon(); ?>
        <script src="../theme.js"></script>
        <link rel="stylesheet" href="../theme.css">
        <link rel="stylesheet" href="create.css">
    </head>
    <body>
        <?php mihiway_render_header($create, ['rootPrefix' => '../', 'showMenu' => true, 'showLogo' => false, 'showAccount' => true]); ?>
        <h1><?php echo $create->getLan('create_art'); ?></h1>
        <div class="create_content">
            <?php if (!empty($errors)) { ?>
                <?php foreach ($errors as $error) { ?>
                    <p class="status-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
                <?php } ?>
            <?php } ?>
            <form method="post" id="create_form">
                <div class="preview_gallery" id="preview_gallery" data-media="<?php echo htmlspecialchars(json_encode($pendingForJs), ENT_QUOTES, 'UTF-8'); ?>"></div>
                <p class="upload_error" id="upload_error"></p>

                <label for="media_input"><?php echo $create->getLan('articel_media'); ?></label>
                <input type="file" id="media_input" accept="image/*,video/mp4" multiple>

                <label for="articel_name"><?php echo $create->getLan('articel_name'); ?></label>
                <input type="text" id="articel_name" name="articel_name">

                <label for="articel_cat"><?php echo $create->getLan('articel_cat'); ?></label>
                <select id="articel_cat" name="articel_cat">
                    <option value=""><?php echo $create->getLan('select_cat'); ?></option>
                    <option value="electronic_and_tech"><?php echo $create->getLan('electronic_and_tech'); ?></option>
                    <option value="books"><?php echo $create->getLan('books'); ?></option>
                    <option value="movies_series_music_games"><?php echo $create->getLan('movies_series_music_games'); ?></option>
                    <option value="home_garden_diy"><?php echo $create->getLan('home_garden_diy'); ?></option>
                    <option value="toys"><?php echo $create->getLan('toys'); ?></option>
                    <option value="clothes_shoes"><?php echo $create->getLan('clothes_shoes'); ?></option>
                    <option value="accessories_watches"><?php echo $create->getLan('accessories_watches'); ?></option>
                    <option value="sport"><?php echo $create->getLan('sport'); ?></option>
                    <option value="vehicles"><?php echo $create->getLan('vehicles'); ?></option>
                    <option value="other"><?php echo $create->getLan('other'); ?></option>
                </select>

                <label for="articel_price"><?php echo $create->getLan('articel_price'); ?></label>
                <input type="number" id="articel_price" name="articel_price" step="0.01" min="0">

                <label for="brand"><?php echo $create->getLan('brand'); ?></label>
                <input type="text" id="brand" name="brand">

                <label for="colour"><?php echo $create->getLan('colour'); ?></label>
                <input type="text" id="colour" name="colour">

                <label for="material"><?php echo $create->getLan('material'); ?></label>
                <input type="text" id="material" name="material">

                <label for="size"><?php echo $create->getLan('size'); ?></label>
                <input type="text" id="size" name="size">

                <label for="articel_desc"><?php echo $create->getLan('articel_desc'); ?></label>
                <textarea id="articel_desc" name="articel_desc" rows="5"></textarea>

                <div class="form_actions">
                    <input type="submit" value="<?php echo $create->getLan('submit'); ?>">
                </div>
            </form>
        </div>
        <script src="create.js"></script>
        <?php mihiway_render_footer($create, ['rootPrefix' => '../']); ?>
    </body>
</html>