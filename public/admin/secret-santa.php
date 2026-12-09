<?php require_once getenv('APP_PATH') . '/src/session.php';
/** @var MYSQLHandler $db */

set_last_page();
requires_admin();

function send_ss_assignment_email($db, $participant_id)
{
    $assignment = $db->ss_assignment_email($participant_id);

    if (!$assignment || empty($assignment['assignment_token'])) {
        return false;
    }

    $base_url = rtrim(getenv('WEBSITE'), '/');

    if (!$base_url) {
        return false;
    }

    $assignment_url = $base_url . '/projects/secret-santa/assignment.php?token=' . urlencode($assignment['assignment_token']);

    $name = htmlspecialchars($assignment['participant_name'], ENT_QUOTES, 'UTF-8');
    $url = htmlspecialchars($assignment_url, ENT_QUOTES, 'UTF-8');


$name = htmlspecialchars($assignment['participant_name'], ENT_QUOTES, 'UTF-8');
$url = htmlspecialchars($assignment_url, ENT_QUOTES, 'UTF-8');

$content = <<<HTML
<div style="background-color:#f4f4f4;padding:32px 16px;font-family:Arial,sans-serif;color:#333333;">
    <div style="max-width:520px;margin:0 auto;background:#ffffff;border:1px solid #e5e5e5;border-radius:8px;overflow:hidden;">

        <div style="background:#24543b;padding:20px 28px;color:#ffffff;">
            <div style="font-size:12px;letter-spacing:2px;font-weight:bold;color:#d8e8dc;">SECRET SANTA</div>
            <div style="font-size:24px;font-weight:bold;margin-top:8px;">Well, here we go.</div>
        </div>

        <div style="padding:28px;">
            <p style="margin:0 0 16px;">Hey, {$name}!</p>

            <p style="margin:0 0 16px;line-height:1.6;">
                The Secret Santa assignments are ready. You've got your person. You know what to do... hopefully.
            </p>

            <p style="margin:0 0 24px;line-height:1.6;">
                Click below to find out who you're buying a gift for:
            </p>

            <div style="text-align:center;margin:28px 0;">
                <a href="{$url}" style="display:inline-block;background:#24543b;color:#ffffff;text-decoration:none;padding:14px 26px;border-radius:5px;font-weight:bold;">
                    View Your Assignment
                </a>
            </div>

            <p style="margin:24px 0 8px;line-height:1.6;">
                Remember, don't tell anyone who you got. That's kind of the whole point.
            </p>

            <p style="margin:0;line-height:1.6;">
                Good luck. Try not to make it weird.
            </p>
        </div>

        <div style="background:#fafafa;border-top:1px solid #eeeeee;padding:16px 28px;font-size:12px;color:#888888;text-align:center;">
           Keep it secret. Or don't. I guess free will exists, even if you choose to suck.
        </div>

    </div>
</div>
HTML;

$sent = email(
    $assignment['participant_email'],
    'Your Secret Santa Assignment',
    $content
);


    if ($sent) {
        return $db->mark_ss_email_sent($participant_id);
    }

    return false;
}


$is_success = false;
$alert_message = false;
$post_attempt = !empty($_POST);

$selected_event = isset($_POST['event_id']) ? (int)$_POST['event_id'] : (int)($_GET['event'] ?? 0);

if ($post_attempt) {

    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'add_event':

            $name = 'New Secret Santa Event';
            $event_date = date('Y-m-d', strtotime('+1 year'));
            $invite_code = bin2hex(random_bytes(8));
            $registration_open = 0;
            $status = 'active';

            $newEventId = $db->add_ss_event(
                    $name,
                    $event_date,
                    $invite_code,
                    $registration_open,
                    $status
            );

            if ($newEventId) {
                $selected_event = $newEventId;
                $is_success = true;
                $alert_message = 'Event created successfully.';
            } else {
                $alert_message = 'Unable to create event.';
            }

            break;


        case 'save_event':

            $event_id = (int)($_POST['event_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $event_date = $_POST['event_date'] ?? '';
            $invite_code = trim($_POST['invite_code'] ?? '');
            $registration_open = (int)($_POST['registration_open'] ?? 0);
            $status = $_POST['status'] ?? 'active';

            if ($event_id && $name && $event_date && $invite_code) {

                $is_success = $db->update_ss_event(
                        $event_id,
                        $name,
                        $event_date,
                        $invite_code,
                        $registration_open,
                        $status
                );

                $alert_message = $is_success
                        ? "Event <b>" . htmlspecialchars($name) . "</b> updated."
                        : "Failed to update event. Please contact admin.";

            } else {
                $alert_message = "Missing required fields. Try again.";
            }

            break;


        case 'add_participant':

            $event_id = (int)($_POST['event_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email_address = trim($_POST['email'] ?? '');
            $wishlist = trim($_POST['wishlist'] ?? '');
            $notes = trim($_POST['notes'] ?? '');

            $event = $db->ss_event($event_id);

            if (!$event || !$event['registration_open'] || $event['status'] !== 'active') {
                $alert_message = "Registration is closed for this event.";
            } elseif ($name && filter_var($email_address, FILTER_VALIDATE_EMAIL)) {

                $is_success = $db->add_ss_participant(
                        $event_id,
                        $name,
                        $email_address,
                        $wishlist,
                        $notes
                );

                $alert_message = $is_success
                        ? "Participant <b>" . htmlspecialchars($name) . "</b> added."
                        : "Failed to add participant. Please contact admin.";

            } else {
                $alert_message = "Please provide a valid name and email address.";
            }

            break;


        case 'save_participant':

            $participant_id = (int)($_POST['participant_id'] ?? 0);
            $name = trim($_POST['name'] ?? '');
            $email_address = trim($_POST['email'] ?? '');
            $wishlist = trim($_POST['wishlist'] ?? '');
            $notes = trim($_POST['notes'] ?? '');
            $is_active = (int)($_POST['is_active'] ?? 0);

            $participant = $db->ss_participant($participant_id);

            if (!$participant) {
                $alert_message = "Participant not found.";
            } elseif (!empty($db->ss_event($participant['event_id'])['draw_completed_at'])) {
                $alert_message = "Reset the assignments before editing participants.";
            } elseif ($name && filter_var($email_address, FILTER_VALIDATE_EMAIL)) {

                $is_success = $db->update_ss_participant(
                        $participant_id,
                        $name,
                        $email_address,
                        $wishlist,
                        $notes,
                        $is_active
                );

                $alert_message = $is_success
                        ? "Participant <b>" . htmlspecialchars($name) . "</b> updated."
                        : "Failed to update participant. Please contact admin.";

            } else {
                $alert_message = "Please provide a valid name and email address.";
            }

            break;


        case 'draw_assignments':

            $event_id = (int)($_POST['event_id'] ?? 0);

            $is_success = $db->draw_ss_assignments($event_id);

            $alert_message = $is_success
                    ? "Assignments successfully generated."
                    : "Unable to generate assignments. Make sure there are at least three active participants and that assignments haven't already been drawn.";

            break;


        case 'reset_assignments':

            $event_id = (int)($_POST['event_id'] ?? 0);

            $is_success = $db->reset_ss_assignments($event_id);

            $alert_message = $is_success
                    ? "Assignments have been reset."
                    : "Failed to reset assignments. Please contact admin.";

            break;

        case 'send_assignment_email':

            $event_id = (int)($_POST['event_id'] ?? 0);
            $participant_id = (int)($_POST['participant_id'] ?? 0);

            $participant = $db->ss_participant($participant_id);

            if (
                    $participant &&
                    $participant['event_id'] == $event_id &&
                    $event_id == $selected_event &&
                    !empty($participant['is_active'])
            ) {
                if (send_ss_assignment_email($db, $participant_id)) {
                    $is_success = true;
                    $alert_message = 'Assignment email sent successfully.';
                } else {
                    $alert_message = 'Unable to send assignment email.';
                }
            } else {
                $alert_message = 'Invalid participant or event.';
            }

            break;


        case 'send_all_emails':

            $event_id = (int)($_POST['event_id'] ?? 0);

            if ($event_id == $selected_event) {

                $participants = $db->ss_participants($event_id);

                $sent = 0;
                $failed = 0;

                foreach ($participants as $participant) {

                    if (!$participant['is_active'] || empty($participant['recipient_id'])) {
                        continue;
                    }

                    if (send_ss_assignment_email($db, $participant['id'])) {
                        $sent++;
                    } else {
                        $failed++;
                    }
                }

                if ($failed === 0) {
                    $is_success = true;
                    $alert_message = "Successfully sent {$sent} assignment emails.";
                } else {
                    $alert_message = "Sent {$sent} emails. Failed to send {$failed} emails.";
                }

            } else {
                $alert_message = 'Invalid event.';
            }

            break;

        default:

            $alert_message = "Unknown operation attempted. Please contact admin.";
            break;
    }
}

// load page data
$events = $db->ss_events();

if (!$selected_event) {
    $selected_event = (int)($events[0]['id'] ?? 0);
}

$event_info = $selected_event ? $db->ss_event($selected_event) : null;

if (!$event_info && !empty($events)) {
    $event_info = $events[0];
    $selected_event = (int)$event_info['id'];
}

$event_participants = $event_info ? $db->ss_participants($selected_event) : [];

$active_participants = array_filter($event_participants, function ($participant) {
    return $participant['is_active'];
});

$assignment_count = count(array_filter($active_participants, function ($participant) {
    return !empty($participant['recipient_id']);
}));

$assignments_complete = !empty($event_info['draw_completed_at']);

$title = 'Admin - Secret Santa';
?>

<!doctype html>
<html lang="en">
<head>
    <?php include 'includes/head.php'; ?>
</head>
<body>

<?php include 'includes/nav.php'; ?>

<main role="main" class="container">

    <?php include 'includes/banner.php'; ?>

    <?php if ($alert_message) { ?>
        <!-- Notice Message -->
        <div class="alert text-center p-3 pt-2 <?php echo $is_success ? 'alert-success' : 'alert-danger' ?>"
             role="alert">
            <h5><?php echo $alert_message ?></h5>
        </div>
    <?php } ?>

    <!-- Events -->
    <div class="my-3 p-3 bg-white rounded shadow-sm">
        <h6 class="border-bottom border-gray pb-2 mb-3">
            Secret Santa Events (<?php echo count($events); ?>)
        </h6>

        <div class="form-row align-items-end">
            <div class="col-md-9 mb-2">
                <form method="get">
                    <label for="eventSelector">Select Event</label>
                    <select class="form-control" id="eventSelector" name="event"
                            onchange="this.form.submit()">
                        <?php foreach ($events as $event) { ?>
                            <option value="<?php echo $event['id']; ?>"
                                    <?php echo $event['id'] == $selected_event ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($event['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </option>
                        <?php } ?>
                    </select>
                </form>
            </div>

            <div class="col-md-3 mb-2">
                <form method="post">
                    <input type="hidden" name="action" value="add_event">
                    <button type="submit" class="btn btn-success btn-block">
                        Add Event
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php if ($event_info) {
        $base_url = rtrim(getenv('WEBSITE'), '/');
        $registration_url = $base_url . '/projects/secret-santa/register.php?code=' . urlencode($event_info['invite_code']);
        ?>
        <!-- Event Settings -->
        <div class="my-3 p-3 bg-white rounded shadow-sm">
            <h6 class="border-bottom border-gray pb-2 mb-3">
                Event Settings
            </h6>

            <form method="post">
                <input type="hidden" name="action" value="save_event">
                <input type="hidden" name="event_id" value="<?php echo $event_info['id']; ?>">

                <div class="form-row">
                    <div class="col-md-6 mb-3">
                        <label for="eventName">Event Name</label>
                        <input type="text" class="form-control" id="eventName"
                               name="name"
                               value="<?php echo htmlspecialchars($event_info['name'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="eventDate">Event Date</label>
                        <input type="date" class="form-control" id="eventDate"
                               name="event_date"
                               value="<?php echo htmlspecialchars($event_info['event_date'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="inviteCode">Invitation Code</label>
                        <input type="text" class="form-control" id="inviteCode"
                               name="invite_code"
                               value="<?php echo htmlspecialchars($event_info['invite_code'], ENT_QUOTES, 'UTF-8'); ?>">
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="registrationOpen">Registration</label>
                        <select class="form-control" id="registrationOpen" name="registration_open">
                            <option value="1"
                                    <?php echo $event_info['registration_open'] ? 'selected' : ''; ?>>
                                Open
                            </option>
                            <option value="0"
                                    <?php echo !$event_info['registration_open'] ? 'selected' : ''; ?>>
                                Closed
                            </option>
                        </select>
                    </div>

                    <div class="col-md-3 mb-3">
                        <label for="eventStatus">Event Status</label>
                        <select class="form-control" id="eventStatus" name="status">
                            <option value="active"
                                    <?php echo $event_info['status'] == 'active' ? 'selected' : ''; ?>>
                                Active
                            </option>
                            <option value="archived"
                                    <?php echo $event_info['status'] == 'archived' ? 'selected' : ''; ?>>
                                Archived
                            </option>
                        </select>
                    </div>
                </div>

                <div class="clearfix">
                    <button type="submit" class="btn btn-primary float-right">
                        Update Event
                    </button>

                    <button type="button" class="btn btn-secondary"
                            onclick="navigator.clipboard.writeText('<?= htmlspecialchars($registration_url, ENT_QUOTES, 'UTF-8') ?>').then(() => alert('Invite link copied!'))">
                        Copy Invite Link
                    </button>

                    <a href="<?= htmlspecialchars($registration_url, ENT_QUOTES, 'UTF-8') ?>"
                       target="_blank" rel="noopener noreferrer"
                       class="btn btn-secondary">
                        View Registration
                    </a>
                </div>
            </form>
        </div>

        <!-- Participants -->
        <div class="my-3 p-3 bg-white rounded shadow-sm">
            <h6 class="border-bottom border-gray pb-2 mb-3">
                Participants (<?php echo count($event_participants); ?>)
                <small class="float-right text-muted">
                    <?php echo count($active_participants); ?> active
                </small>
            </h6>

            <?php foreach ($event_participants as $participant) { ?>
                <div class="container">

                    <div class="form-row align-items-center pb-2 border-bottom">

                        <div class="col-md-1 mb-2">
                            <small class="text-muted">
                                #<?php echo $participant['id']; ?>
                            </small>
                        </div>

                        <div class="col-md-3 mb-2">
                            <strong>
                                <?php echo htmlspecialchars($participant['name'], ENT_QUOTES, 'UTF-8'); ?>
                            </strong>
                            <div class="small text-muted">
                                <?php echo $participant['is_active'] ? 'Active' : 'Disabled'; ?>
                                &bull;
                                Signed up <?php echo date('M j, Y g:i A', strtotime($participant['created_at'])); ?>
                            </div>
                        </div>

                        <div class="col-md-3 mb-2">
                            <small>
                                <?php echo htmlspecialchars($participant['email'], ENT_QUOTES, 'UTF-8'); ?>
                            </small>
                        </div>

                        <div class="col-md-2 mb-2">

                            <?php if (!$participant['is_active']) { ?>
                                <span class="badge badge-secondary">Disabled</span>
                            <?php } elseif (!empty($participant['recipient_id'])) { ?>
                                <span class="badge badge-success">Assigned</span>
                            <?php } else { ?>
                                <span class="badge badge-warning">Pending</span>
                            <?php } ?>

                            <?php if ($assignments_complete && $participant['is_active']) { ?>
                                <div class="small text-muted mt-1">
                                    <?php
                                    echo !empty($participant['email_sent_at'])
                                            ? 'Sent ' . date('M j, Y', strtotime($participant['email_sent_at']))
                                            : 'Email not sent';
                                    ?>
                                </div>
                            <?php } ?>

                        </div>

                        <div class="col-md-3 mb-2 text-right">

                            <?php if ($assignments_complete && $participant['is_active']) { ?>

                                <form method="post" class="d-inline-block">
                                    <input type="hidden" name="action" value="send_assignment_email">
                                    <input type="hidden" name="event_id" value="<?php echo $selected_event; ?>">
                                    <input type="hidden" name="participant_id" value="<?php echo $participant['id']; ?>">

                                    <button type="submit" class="btn btn-sm btn-outline-secondary"
                                            onclick="return confirm('<?php echo !empty($participant['email_sent_at'])
                                                    ? "Resend this participant's assignment email?"
                                                    : "Send this participant's assignment email?"; ?>');">

                                        <?php echo !empty($participant['email_sent_at']) ? 'Resend Email' : 'Send Email'; ?>

                                    </button>
                                </form>

                            <?php } ?>

                            <button type="button" class="btn btn-sm btn-primary"
                                    data-toggle="collapse"
                                    data-target="#participant-<?php echo $participant['id']; ?>">
                                Edit
                            </button>

                        </div>
                    </div>

                    <!-- Participant Edit Form -->
                    <form method="post" class="collapse" id="participant-<?php echo $participant['id']; ?>">
                        <input type="hidden" name="action" value="save_participant">
                        <input type="hidden" name="event_id" value="<?php echo $selected_event; ?>">
                        <input type="hidden" name="participant_id" value="<?php echo $participant['id']; ?>">
                        <div class="p-3 bg-light rounded mb-3">

                            <div class="form-row">

                                <div class="col-md-6 mb-2">
                                    <label for="name-<?php echo $participant['id']; ?>">Name</label>
                                    <input type="text" class="form-control"
                                           id="name-<?php echo $participant['id']; ?>"
                                           name="name"
                                           value="<?php echo htmlspecialchars($participant['name'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="col-md-6 mb-2">
                                    <label for="email-<?php echo $participant['id']; ?>">Email</label>
                                    <input type="email" class="form-control"
                                           id="email-<?php echo $participant['id']; ?>"
                                           name="email"
                                           value="<?php echo htmlspecialchars($participant['email'], ENT_QUOTES, 'UTF-8'); ?>">
                                </div>

                                <div class="col-md-12 mb-2">
                                    <label for="wishlist-<?php echo $participant['id']; ?>">Wishlist</label>
                                    <textarea class="form-control"
                                              id="wishlist-<?php echo $participant['id']; ?>"
                                              name="wishlist"
                                              rows="2"><?php echo htmlspecialchars($participant['wishlist'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>

                                <div class="col-md-12 mb-2">
                                    <label for="notes-<?php echo $participant['id']; ?>">Additional Notes</label>
                                    <textarea class="form-control"
                                              id="notes-<?php echo $participant['id']; ?>"
                                              name="notes"
                                              rows="2"><?php echo htmlspecialchars($participant['notes'], ENT_QUOTES, 'UTF-8'); ?></textarea>
                                </div>

                                <div class="col-md-6 mb-2">
                                    <label for="status-<?php echo $participant['id']; ?>">Status</label>
                                    <select class="form-control"
                                            id="status-<?php echo $participant['id']; ?>"
                                            name="is_active">
                                        <option value="1"
                                                <?php echo $participant['is_active'] ? 'selected' : ''; ?>>
                                            Active
                                        </option>
                                        <option value="0"
                                                <?php echo !$participant['is_active'] ? 'selected' : ''; ?>>
                                            Disabled
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-2 d-flex align-items-end justify-content-end">
                                    <button type="submit" class="btn btn-primary">
                                        Save Changes
                                    </button>
                                </div>

                            </div>
                        </div>
                    </form>

                </div>
            <?php } ?>
        </div>

        <!-- Assignment Draw -->
        <div class="my-3 p-3 bg-white rounded shadow-sm">
            <h6 class="border-bottom border-gray pb-2 mb-3">
                Assignment Draw
            </h6>

            <div class="form-row mb-3">

                <div class="col-md-4 mb-2">
                    <div class="p-3 bg-light rounded">
                        <div class="small text-muted">Active Participants</div>
                        <h4 class="mb-0">
                            <?php echo count($active_participants); ?>
                        </h4>
                    </div>
                </div>

                <div class="col-md-4 mb-2">
                    <div class="p-3 bg-light rounded">
                        <div class="small text-muted">Assignments</div>
                        <h4 class="mb-0">
                            <?php echo $assignment_count; ?> /
                            <?php echo count($active_participants); ?>
                        </h4>
                    </div>
                </div>

                <div class="col-md-4 mb-2">
                    <div class="p-3 bg-light rounded">
                        <div class="small text-muted">Draw Status</div>
                        <h4 class="mb-0">
                            <?php echo $assignments_complete ? 'Complete' : 'Not Drawn'; ?>
                        </h4>
                    </div>
                </div>

            </div>

            <div class="mb-3">
                <strong>Assignment Rules</strong>
                <ul class="small text-muted mb-0">
                    <li>Participants cannot be assigned to themselves.</li>
                    <li>Reciprocal assignments are not allowed.</li>
                    <li>Only active participants are included.</li>
                </ul>
            </div>

            <?php if ($assignments_complete) { ?>

                <div class="alert alert-success">
                    Assignments have been generated. No emails have been sent automatically.
                </div>

                <form method="post" class="d-inline-block mr-2 mb-2">
                    <input type="hidden" name="action" value="send_all_emails">
                    <input type="hidden" name="event_id" value="<?php echo $selected_event; ?>">

                    <button type="submit" class="btn btn-success"
                            onclick="return confirm('Send assignment emails to all active participants?');">
                        Send All Emails
                    </button>
                </form>

                <form method="post" class="d-inline-block mb-2">
                    <input type="hidden" name="action" value="reset_assignments">
                    <input type="hidden" name="event_id" value="<?php echo $selected_event; ?>">

                    <button type="submit" class="btn btn-outline-danger"
                            onclick="return confirm('This will erase all assignments and email history. Continue?');">
                        Reset Assignments
                    </button>
                </form>

            <?php } else { ?>

                <div class="alert alert-info">
                    Assignments have not been generated yet.
                </div>

                <form method="post">
                    <input type="hidden" name="action" value="draw_assignments">
                    <input type="hidden" name="event_id" value="<?php echo $selected_event; ?>">

                    <button type="submit" class="btn btn-primary"
                            onclick="return confirm('Generate assignments for this event?');">
                        Draw Assignments
                    </button>
                </form>

                <?php if (count($active_participants) < 3) { ?>
                    <small class="d-block text-muted mt-2">
                        At least 3 active participants are required.
                    </small>
                <?php } ?>

            <?php } ?>

        </div>

    <?php } else { ?>

        <div class="alert alert-info">
            No events have been created yet. Add an event to get started.
        </div>

    <?php } ?>

</main>

<?php include getenv('APP_PATH') . '/public/includes/footer.php'; ?>

</body>
</html>
