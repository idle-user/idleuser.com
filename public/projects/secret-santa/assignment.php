<?php
require_once getenv('APP_PATH') . '/src/session.php';
/** @var MYSQLHandler $db */

$token = $_GET['token'] ?? '';
$assignment = null;

if (is_string($token) && preg_match('/\A[a-f0-9]{32}\z/', $token)) {
    $assignment = $db->ss_assignment($token);
}

$page_title = 'Your Secret Santa Assignment';
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <?php
    $meta = [
            "og:title" => $page_title,
            "og:description" => "Your Secret Santa assignment is waiting. Open your private assignment to find out who you're shopping for.",
            "robots" => "noindex, nofollow",
    ];
    echo page_meta($meta);
    ?>
</head>
<body>

<div class="page">

    <header class="hero">
        <div class="hero-content">
            <div class="eyebrow">
                <?= htmlspecialchars($assignment['event_name'] ?? 'Secret Santa') ?>
            </div>
            <h1>The results are in.</h1>
            <p>Good luck. You're going to need it.</p>
        </div>
    </header>

    <main class="content">
        <section class="card">

            <?php if (!$assignment) { ?>

                <div class="closed">
                    <h2>Assignment not found</h2>
                    <p class="intro">
                        This link doesn't work. Either you got the wrong one or I messed something up. Contact whoever organized this.
                    </p>
                </div>

            <?php } else { ?>

                <p class="intro" style="text-align:center;">
                    Hey, <?= htmlspecialchars($assignment['participant_name']) ?>!
                    Your Secret Santa assignment is...
                </p>

                <h2 style="text-align:center; font-size:36px;">
                    <?= htmlspecialchars($assignment['recipient_name']) ?>
                </h2>

                <p class="hint" style="text-align:center;">
                    Congratulations. Try not to mess this up.
                </p>

                <hr class="divider">

                <h3>Wishlist</h3>

                <?php if (!empty($assignment['recipient_wishlist'])) { ?>

                    <p class="intro">
                        <?= nl2br(htmlspecialchars($assignment['recipient_wishlist'])) ?>
                    </p>

                <?php } else { ?>

                    <p class="intro">
                        No wishlist provided. You're on your own.
                        Good luck.
                    </p>

                <?php } ?>

                <?php if (!empty($assignment['recipient_notes'])) { ?>

                    <h3>Additional notes</h3>

                    <p class="intro">
                        <?= nl2br(htmlspecialchars($assignment['recipient_notes'])) ?>
                    </p>

                <?php } ?>

                <div class="notice">
                    <span class="notice-icon">✦</span>
                    <span>
                        Keep your assignment to yourself.
                        Don't share this link or ruin the surprise.
                    </span>
                </div>

                <p class="hint" style="text-align:center; margin-top:15px;">
                    If this isn't your name or your assignment, contact whoever organized this.
                </p>

            <?php } ?>

        </section>
    </main>

    <footer>
        I'm not being paid to do this :(
    </footer>

</div>

</body>
</html>
