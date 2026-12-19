<?php

require_once __DIR__ . '/../lan/lan.php';
require_once __DIR__ . '/../inc/header.php';

class ArticleView extends Lan {
    public function __construct() {
        parent::__construct();
    }
}

$view = new ArticleView();

mihiway_handle_syslang_post($view);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['userId'])) {
    header('Location: ../log/login.php');
    exit;
}

$artId = (int) ($_GET['id'] ?? 0);
$article = null;
$media = [];

if ($artId > 0) {
    $artResult = $view->qry("SELECT a.*, u.username AS seller_username
        FROM al_art a
        JOIN al_usr u ON u.id = a.usr_id
        WHERE a.id = {$artId} LIMIT 1;");
    if ($artResult && $artResult->num_rows > 0) {
        $article = mysqli_fetch_assoc($artResult);

        $mediaResult = $view->qry("SELECT media_type, img_path FROM al_art_img WHERE art_id = {$artId} ORDER BY position ASC;");
        if ($mediaResult) {
            while ($mediaRow = mysqli_fetch_assoc($mediaResult)) {
                $media[] = $mediaRow;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <?php mihiway_render_favicon(); ?>
        <script src="../theme.js"></script>
        <link rel="stylesheet" href="../theme.css">
        <link rel="stylesheet" href="view.css">
    </head>
    <body>
        <?php mihiway_render_header($view, ['rootPrefix' => '../', 'showMenu' => true, 'showLogo' => false, 'showAccount' => true]); ?>
        <?php if (!$article) { ?>
            <h1><?php echo htmlspecialchars($view->getLan('art_not_found'), ENT_QUOTES, 'UTF-8'); ?></h1>
        <?php } else { ?>
            <div class="view_wrap">
                <div class="view_content">
                    <div class="view_gallery">
                        <div class="view_main_img" id="view_main_img">
                            <?php if (empty($media)) { ?>
                                <div class="view_img_placeholder"></div>
                            <?php } elseif ($media[0]['media_type'] === 'video') { ?>
                                <video id="view_main_media" controls preload="metadata" src="<?php echo htmlspecialchars(mihiway_upload_url($media[0]['img_path']), ENT_QUOTES, 'UTF-8'); ?>"></video>
                            <?php } else { ?>
                                <img id="view_main_media" src="<?php echo htmlspecialchars(mihiway_upload_url($media[0]['img_path']), ENT_QUOTES, 'UTF-8'); ?>" alt="">
                            <?php } ?>
                        </div>
                        <?php if (count($media) > 1) { ?>
                            <div class="view_thumbs">
                                <?php foreach ($media as $index => $item) { ?>
                                    <?php $itemUrl = htmlspecialchars(mihiway_upload_url($item['img_path']), ENT_QUOTES, 'UTF-8'); ?>
                                    <?php if ($item['media_type'] === 'video') { ?>
                                        <div class="view_thumb view_thumb_video<?php echo $index === 0 ? ' active' : ''; ?>" data-type="video" data-full="<?php echo $itemUrl; ?>">
                                            <video muted preload="metadata" src="<?php echo $itemUrl; ?>"></video>
                                            <span class="view_play_icon">&#9658;</span>
                                        </div>
                                    <?php } else { ?>
                                        <img class="view_thumb<?php echo $index === 0 ? ' active' : ''; ?>" data-type="image" src="<?php echo $itemUrl; ?>" alt="" data-full="<?php echo $itemUrl; ?>">
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="view_info">
                        <h1><?php echo htmlspecialchars($article['articel_name'], ENT_QUOTES, 'UTF-8'); ?></h1>
                        <div class="view_cat"><?php echo htmlspecialchars($view->getLan($article['articel_cat']), ENT_QUOTES, 'UTF-8'); ?></div>
                        <div class="view_price"><?php echo number_format((float) $article['articel_price'], 2, ',', '.'); ?> &euro;</div>
                        <div class="view_actions">
                            <button type="button" class="view_buy_now"><?php echo htmlspecialchars($view->getLan('buy_now'), ENT_QUOTES, 'UTF-8'); ?></button>
                            <button type="button" class="view_make_offer"><?php echo htmlspecialchars($view->getLan('make_offer'), ENT_QUOTES, 'UTF-8'); ?></button>
                        </div>
                        <div class="view_seller"><?php echo htmlspecialchars($view->getLan('seller'), ENT_QUOTES, 'UTF-8'); ?>: <strong><?php echo htmlspecialchars($article['seller_username'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
                    </div>
                </div>
                <div class="view_details">
                    <ul class="view_attrs">
                        <?php if (!empty($article['brand'])) { ?>
                            <li><strong><?php echo htmlspecialchars($view->getLan('brand'), ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($article['brand'], ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php } ?>
                        <?php if (!empty($article['colour'])) { ?>
                            <li><strong><?php echo htmlspecialchars($view->getLan('colour'), ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($article['colour'], ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php } ?>
                        <?php if (!empty($article['material'])) { ?>
                            <li><strong><?php echo htmlspecialchars($view->getLan('material'), ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($article['material'], ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php } ?>
                        <?php if (!empty($article['size'])) { ?>
                            <li><strong><?php echo htmlspecialchars($view->getLan('size'), ENT_QUOTES, 'UTF-8'); ?>:</strong> <?php echo htmlspecialchars($article['size'], ENT_QUOTES, 'UTF-8'); ?></li>
                        <?php } ?>
                    </ul>

                    <?php if (!empty($article['articel_desc'])) { ?>
                        <div class="view_desc_box">
                            <h2><?php echo htmlspecialchars($view->getLan('articel_desc'), ENT_QUOTES, 'UTF-8'); ?></h2>
                            <p class="view_desc"><?php echo nl2br(htmlspecialchars($article['articel_desc'], ENT_QUOTES, 'UTF-8')); ?></p>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <script src="view.js"></script>
        <?php } ?>
        <?php mihiway_render_footer($view, ['rootPrefix' => '../']); ?>
    </body>
</html>
