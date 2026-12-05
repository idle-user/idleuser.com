<?php
require_once getenv('APP_PATH') . '/src/session.php';
/** @var MYSQLHandler $db */
$page_title = 'Secret Santa - Register';

$submitted_code = '';
$event_info = false;
$registration_error = false;
$registration_success = false;

// get the invitation code
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submitted_code = $_POST['code'] ?? '';
} else {
    $submitted_code = $_GET['code'] ?? '';
}

// validate the invitation code
if (is_string($submitted_code) && $submitted_code !== '') {
    $event_info = $db->ss_event_by_invite_code($submitted_code);

    if (!$event_info || !hash_equals($event_info['invite_code'], $submitted_code)) {
        $event_info = false;
    }
}

// handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $event_info) {

    if ($event_info['status'] !== 'active' || !$event_info['registration_open']) {
        $registration_error = 'Registration is closed for this event.';
    } else {

        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $wishlist = trim($_POST['wishlist'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if ($name === '' || strlen($name) > 150) {
            $registration_error = 'Please enter a valid name.';
        } elseif (
                !filter_var($email, FILTER_VALIDATE_EMAIL) ||
                strlen($email) > 254
        ) {
            $registration_error = 'Please enter a valid email address.';
        } elseif (strlen($wishlist) > 2000) {
            $registration_error = 'Your wishlist is too long.';
        } elseif (strlen($notes) > 1000) {
            $registration_error = 'Your additional notes are too long.';
        } else {

            $success = $db->add_ss_participant(
                    $event_info['id'],
                    $name,
                    $email,
                    $wishlist,
                    $notes
            );

            if ($success) {
                header('Location: register.php?code=' . urlencode($submitted_code) . '&registered=1');
                exit;
            } else {
                $registration_error = 'Something went wrong while registering. Please try again.';
            }
        }
    }
}

// event info
$valid_invitation = (bool)$event_info;
$event_name = $event_info ? $event_info['name'] : '';
$registration_open = ($event_info && $event_info['status'] === 'active' && $event_info['registration_open']);
$registration_success = ($valid_invitation && isset($_GET['registered']) && $_GET['registered'] === '1');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#172c24">
    <title><?= htmlspecialchars($page_title) ?></title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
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

    <header class="hero">
        <div class="hero-content">
            <div class="eyebrow">It's that time of year again</div>
            <h1>Secret Santa</h1>
            <p><?= htmlspecialchars($event_name) ?></p>
        </div>
    </header>

    <main class="content">
        <section class="card">

            <?php if ($registration_error) { ?>
                <div class="notice">
                    <?= htmlspecialchars($registration_error, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php } ?>

            <?php if (!$valid_invitation) { ?>

                <div class="closed">
                    <div class="closed-icon">?</div>
                    <h2>Wrong link?</h2>
                    <p class="intro">
                        This invitation doesn't look right. Double-check the link
                        you received. If it still doesn't work, ask whoever sent it
                        to you. They probably know what they're doing.
                    </p>
                </div>

            <?php } elseif ($registration_success) { ?>

                <div class="closed">
                    <div class="closed-icon">✓</div>
                    <h2>You're on the list!</h2>
                    <p class="intro">
                        You're on the list!
                        Keep an eye on your inbox for your assignment.
                        Until then, keep quiet and pretend you know nothing.
                    </p>
                </div>

            <?php } elseif (!$registration_open) { ?>

                <div class="closed">
                    <div class="closed-icon">🎄</div>
                    <h2>You're too late</h2>
                    <p class="intro">
                        Sign-ups are closed. The names have been drawn, so there's no getting out of it now.
                        Check your inbox (and spam folder) for your assignment. If it's missing,
                        bother whoever invited you. Complaints about your assignment will be ignored.
                    </p>
                </div>

            <?php } else { ?>

                <h2>Sign me up</h2>
                <p class="intro">
                    Fill this out to join the exchange. Give your Secret Santa a few ideas
                    so they don't have to guess. Gift cards and cash are technically gifts,
                    but come on... that's just shopping with extra steps.
                </p>

                <form method="POST" action="register.php"
                      onsubmit="return confirm('Before you commit...\n\nYou won\'t be able to edit your registration once submitted. Double-check your name, email, and wishlist before continuing.\n\nNeed to make a change later? You can resubmit, just let the organizer know so they can remove the duplicate registration.\n\nReady to sign up?');"
                >

                    <input type="hidden" name="code" value="<?= htmlspecialchars($submitted_code, ENT_QUOTES, 'UTF-8') ?>">

                    <div class="field">
                        <label for="name">Your name</label>
                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="First and last name"
                            maxlength="100"
                            autocomplete="name"
                            required
                        >
                    </div>

                    <div class="field">
                        <label for="email">Email address</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="you@example.com"
                            maxlength="254"
                            autocomplete="email"
                            required
                        >
                        <div class="hint">
                            We'll send your assignment here. Make sure it's an email you actually check.
                            If you have trouble, ask whoever invited you. They probably have the link.
                        </div>
                    </div>

                    <hr class="divider">

                    <div class="field">
                        <label for="wishlist">
                            Wishlist <span class="optional">(optional)</span>
                        </label>
                        <textarea
                            id="wishlist"
                            name="wishlist"
                            placeholder="Gift ideas, hobbies, favorite snacks, sizes, links... anything that helps."
                            maxlength="2000"
                        ></textarea>
                    </div>

                    <div class="field">
                        <label for="notes">
                            Additional notes <span class="optional">(optional)</span>
                        </label>
                        <textarea
                            id="notes"
                            name="notes"
                            placeholder="Anything else your Secret Santa should know?"
                            maxlength="1000"
                            style="min-height: 75px;"
                        ></textarea>
                    </div>

                    <button type="submit" class="submit">
                        Sign Me Up
                    </button>

                    <div class="notice">
                        <span class="notice-icon">✦</span>
                        <span>
                            Your information will be used for the exchange.
                            Your assignment will be sent privately by email.
                            Please don't spoil the surprise.
                        </span>
                    </div>

                </form>

            <?php } ?>

        </section>
    </main>

    <footer>
        I'm not being paid to do this :(
    </footer>

</div>
</body>
</html>
