<?php

require_once __DIR__ . '/../lan/lan.php';
require_once __DIR__ . '/../inc/header.php';
require_once __DIR__ . '/../fct/fct.php';

class SellerDash extends Lan {
    public function __construct() {
    parent::__construct();
    }
}

$sellerDash = new SellerDash();

mihiway_handle_syslang_post($sellerDash);

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['userId'])) {
    header('Location: ../log/login.php');
    exit;
}

$usrId = (int) $_SESSION['userId'];
$myArticles = [];
$artResult = $sellerDash->qry("SELECT a.id, a.articel_name, a.articel_price, a.articel_cat, a.status,
    (SELECT img_path FROM al_art_img WHERE art_id = a.id ORDER BY position ASC LIMIT 1) AS preview_path,
    (SELECT media_type FROM al_art_img WHERE art_id = a.id ORDER BY position ASC LIMIT 1) AS preview_type
    FROM al_art a WHERE a.usr_id = {$usrId} ORDER BY a.created_at DESC;");
if ($artResult) {
    while ($row = mysqli_fetch_assoc($artResult)) {
        $myArticles[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
    <head>
        <?php mihiway_render_favicon(); ?>
        <script src="../theme.js"></script>
        <link rel="stylesheet" href="../theme.css">
        <link rel="stylesheet" href="seller_dash.css">
        <style>
            .dash_pies {
                display: flex;
                flex-wrap: wrap;
                justify-content: center;
                gap: 32px;
                margin: 24px auto;
            }

            .dash_pie_item {
                display: flex;
                flex-direction: column;
                align-items: center;
                width: 150px;
            }

            .dash_pie {
                width: 130px;
                height: 130px;
                border-radius: 50%;
                margin-bottom: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                background: royalblue;
            }

            .dash_pie_inner {
                width: 96px;
                height: 96px;
                border-radius: 50%;
                background: light-dark(#f0f2f2, dimgrey);
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                font-weight: bold;
                text-align: center;
            }

            .dash_pie_label {
                text-align: center;
                font-size: 14px;
            }

            .reviews_box {
                display: flex;
                flex-direction: column;
                align-items: center;
                margin: 24px auto;
            }

            .reviews_smileys {
                display: flex;
                justify-content: center;
                gap: 32px;
                margin-bottom: 8px;
            }

            .reviews_smiley_item {
                display: flex;
                flex-direction: column;
                align-items: center;
                width: 90px;
            }

            .reviews_smiley {
                width: 64px;
                height: 64px;
                margin-bottom: 6px;
            }

            .reviews_percent {
                font-weight: bold;
                font-size: 15px;
            }

            .reviews_total {
                margin-top: 4px;
                font-size: 14px;
            }
        </style>
    </head>
    <body>
        <?php mihiway_render_header($sellerDash, ['rootPrefix' => '../', 'showMenu' => true, 'showLogo' => false, 'showAccount' => true]); ?>
        <h1><?php echo $sellerDash->getLan('seller_dash'); ?></h1>
        <?php mihiway_render_footer($sellerDash, ['rootPrefix' => '../']);?>
        <div class="dash_pies">
            <div class="dash_pie_item">
                <div class="dash_pie">
                    <div class="dash_pie_inner">12</div>
                </div>
                <div class="dash_pie_label"><?php b($sellerDash->getLan('saved_articles_in_last_30_days')); ?></div>
            </div>
            <div class="dash_pie_item">
                <div class="dash_pie">
                    <div class="dash_pie_inner">34</div>
                </div>
                <div class="dash_pie_label"><?php b($sellerDash->getLan('selled_articles_in_last_30_days')); ?></div>
            </div>
            <div class="dash_pie_item">
                <div class="dash_pie">
                    <div class="dash_pie_inner">1.200 €</div>
                </div>
                <div class="dash_pie_label"><?php b($sellerDash->getLan('revenue_in_last_30_days')); ?></div>
            </div>
            <div class="dash_pie_item">
                <div class="dash_pie">
                    <div class="dash_pie_inner">450 €</div>
                </div>
                <div class="dash_pie_label"><?php b($sellerDash->getLan('profit_in_last_30_days')); ?></div>
            </div>
            <div class="dash_pie_item">
                <div class="dash_pie">
                    <div class="dash_pie_inner">78</div>
                </div>
                <div class="dash_pie_label"><?php b($sellerDash->getLan('total_saled_articles')); ?></div>
            </div>
        </div>
        <br>
        <p style="text-align: center;"><?php b($sellerDash->getLan('reviews')); ?></p>
        <div class="reviews_box">
            <div class="reviews_smileys">
                <div class="reviews_smiley_item">
                    <svg class="reviews_smiley" viewBox="0 0 64 64">
                        <circle cx="32" cy="32" r="28" fill="none" stroke="#4caf50" stroke-width="3"/>
                        <circle cx="22" cy="26" r="3" fill="#4caf50"/>
                        <circle cx="42" cy="26" r="3" fill="#4caf50"/>
                        <path d="M20,38 Q32,50 44,38" fill="none" stroke="#4caf50" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <div class="reviews_percent">70%</div>
                </div>
                <div class="reviews_smiley_item">
                    <svg class="reviews_smiley" viewBox="0 0 64 64">
                        <circle cx="32" cy="32" r="28" fill="none" stroke="#ffc107" stroke-width="3"/>
                        <circle cx="22" cy="26" r="3" fill="#ffc107"/>
                        <circle cx="42" cy="26" r="3" fill="#ffc107"/>
                        <line x1="20" y1="42" x2="44" y2="42" stroke="#ffc107" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <div class="reviews_percent">20%</div>
                </div>
                <div class="reviews_smiley_item">
                    <svg class="reviews_smiley" viewBox="0 0 64 64">
                        <circle cx="32" cy="32" r="28" fill="none" stroke="#f44336" stroke-width="3"/>
                        <circle cx="22" cy="26" r="3" fill="#f44336"/>
                        <circle cx="42" cy="26" r="3" fill="#f44336"/>
                        <path d="M20,46 Q32,34 44,46" fill="none" stroke="#f44336" stroke-width="3" stroke-linecap="round"/>
                    </svg>
                    <div class="reviews_percent">10%</div>
                </div>
            </div>
            <div class="reviews_total">insg. 45 Bewertungen</div>
        </div>
        <div class="create_art">
            <a href="create.php"><?php br(); b($sellerDash->getLan('create_new_article')); ?></a>
        </div>
        <p style="text-align: center;"><?php b($sellerDash->getLan('my_articles')); ?></p>
        <div class="my_articles_grid">
            <?php if (empty($myArticles)) { ?>
                <p style="text-align: center;"><?php echo htmlspecialchars($sellerDash->getLan('no_articles_yet'), ENT_QUOTES, 'UTF-8'); ?></p>
            <?php } else { foreach ($myArticles as $article) { ?>
                <a class="my_article_card" href="view.php?id=<?php echo (int) $article['id']; ?>">
                    <div class="my_article_img">
                        <?php if (empty($article['preview_path'])) { ?>
                            <div class="my_article_img_placeholder"></div>
                        <?php } elseif ($article['preview_type'] === 'video') { ?>
                            <video muted preload="metadata" src="<?php echo htmlspecialchars(mihiway_upload_url($article['preview_path']), ENT_QUOTES, 'UTF-8'); ?>"></video>
                            <span class="my_article_play_icon">&#9658;</span>
                        <?php } else { ?>
                            <img src="<?php echo htmlspecialchars(mihiway_upload_url($article['preview_path']), ENT_QUOTES, 'UTF-8'); ?>" alt="">
                        <?php } ?>
                    </div>
                    <div class="my_article_name"><?php echo htmlspecialchars($article['articel_name'], ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="my_article_cat"><?php echo htmlspecialchars($sellerDash->getLan($article['articel_cat']), ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="my_article_price"><?php echo number_format((float) $article['articel_price'], 2, ',', '.'); ?> &euro;</div>
                    <div class="my_article_status my_article_status_<?php echo htmlspecialchars($article['status'], ENT_QUOTES, 'UTF-8'); ?>">
                        <?php echo htmlspecialchars($sellerDash->getLan('status_' . $article['status']), ENT_QUOTES, 'UTF-8'); ?>
                    </div>
                </a>
            <?php } } ?>
        </div>
        <script>
            function mihiwaySmartFit(img) {
                var threshold = 1.4;
                function check() {
                    if (!img.naturalWidth || !img.naturalHeight) { return; }
                    var ratio = img.naturalWidth / img.naturalHeight;
                    if (ratio > threshold || ratio < 1 / threshold) {
                        img.classList.add('fit_contain');
                    }
                }
                if (img.complete) { check(); } else { img.addEventListener('load', check); }
            }
            document.querySelectorAll('.my_article_img img').forEach(mihiwaySmartFit);
        </script>
    </body>
</html>