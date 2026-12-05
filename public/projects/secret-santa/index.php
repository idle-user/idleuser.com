<?php
require_once getenv('APP_PATH') . '/src/session.php';
$page_title = 'Secret Santa';

$code = (isset($_GET['code']) && is_string($_GET['code'])) ? trim($_GET['code']) : '';
?>

<!doctype html>
<html lang="en">
<head>
    <title><?= htmlspecialchars($page_title) ?></title>
    <link rel="stylesheet" href="./assets/css/style.css">
    <?php
    $meta = [
            "og:title" => $page_title,
            "og:description" => "You've been invited to join the Secret Santa exchange. Enter your invitation code to sign up.",
            "robots" => "noindex, nofollow",
    ];
    echo page_meta($meta);
    ?>
</head>
<body>

<div class="page">
    <div class="hero">
        <div class="hero-content">
            <span class="eyebrow">The most wonderful time of the year</span>
            <h1>Secret Santa</h1>
            <p class="intro">
                A little gift giving, a little mystery, and hopefully no terrible gifts.
            </p>
        </div>
    </div>

    <div class="content">
        <div class="card">
            <h2>Got an invitation?</h2>
            <p class="intro">
                Use the link you were sent, or enter your invitation code below to sign up.
            </p>

            <form action="register.php" method="get">
                <div class="field">
                    <label for="code">Invitation code</label>
                    <input
                            type="text"
                            id="code"
                            name="code"
                            class="form-control"
                            value="<?= htmlspecialchars($code, ENT_QUOTES, 'UTF-8') ?>"
                            placeholder="Enter your invitation code"
                            required
                    >
                </div>

                <button type="submit" class="submit">
                    Continue
                </button>
            </form>
        </div>
    </div>

    <footer>
        I'm not being paid to do this :(
    </footer>
</div>

</body>
</html>