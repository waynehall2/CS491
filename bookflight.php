<?php
require_once("database.php");

// -------------------------------
// Helper: sanitize text fields
// -------------------------------
function clean($value) {
    return htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
}

// -------------------------------
// STEP 2: Finalize booking
// -------------------------------
if (isset($_POST['confirm_booking'])) {

    $flight_id = (int) $_POST['flight_id'];
    $return_flight_id = (int) $_POST['return_flight_id'];
    $seats = (int) $_POST['seats'];

    if ($seats < 1 || $seats > 5) {
        die("Invalid number of seats.");
    }

    // Generate purchase number
    $pn = "PN" . bin2hex(random_bytes(4));

    // Fetch flights
    $stmt = $mysqli->prepare("SELECT * FROM flights WHERE id = ?");
    $stmt->bind_param("i", $flight_id);
    $stmt->execute();
    $outbound = $stmt->get_result()->fetch_assoc();

    $stmt->bind_param("i", $return_flight_id);
    $stmt->execute();
    $return = $stmt->get_result()->fetch_assoc();

    if (!$outbound || !$return) {
        die("Invalid flight selection.");
    }

    if ($return['flight_date'] <= $outbound['flight_date']) {
        die("Return flight must be after outbound flight.");
    }

    if ($outbound['seats_available'] < $seats || $return['seats_available'] < $seats) {
        die("Not enough seats available.");
    }

    // -------------------------------
    // Begin transaction
    // -------------------------------
    $mysqli->begin_transaction();

    try {

        // Insert booking
        $stmt = $mysqli->prepare("
            INSERT INTO bookings (purchase_number, flight_id, return_flight_id, seats_booked)
            VALUES (?, ?, ?, ?)
        ");
        $stmt->bind_param("siii", $pn, $flight_id, $return_flight_id, $seats);
        $stmt->execute();

        // Insert passengers for both flights
        $stmt = $mysqli->prepare("
            INSERT INTO passengers (purchase_number, flight_id, first_name, last_name)
            VALUES (?, ?, ?, ?)
        ");

        for ($i = 1; $i <= $seats; $i++) {
            $first = clean($_POST["first_name_$i"]);
            $last = clean($_POST["last_name_$i"]);

            $stmt->bind_param("siss", $pn, $flight_id, $first, $last);
            $stmt->execute();

            $stmt->bind_param("siss", $pn, $return_flight_id, $first, $last);
            $stmt->execute();
        }

        // Deduct seats
        $stmt = $mysqli->prepare("UPDATE flights SET seats_available = seats_available - ? WHERE id = ?");
        $stmt->bind_param("ii", $seats, $flight_id);
        $stmt->execute();

        $stmt->bind_param("ii", $seats, $return_flight_id);
        $stmt->execute();

        // Commit transaction
        $mysqli->commit();

    } catch (Exception $e) {
        $mysqli->rollback();
        die("Booking failed. Please try again.");
    }

    // -------------------------------
    // Confirmation Page
    // -------------------------------
    ?>
    <html>
    <head>
        <title>Booking Confirmed</title>
        <link rel="stylesheet" href="css/style.css">
    </head>
    <body>

    <h2>Booking Confirmed</h2>
    <p>Purchase Number: <b><?= $pn ?></b></p>
    <p>Seats booked: <?= $seats ?></p>

    <h3>Outbound Flight</h3>
    <p>Route: <?= clean($outbound['route']) ?></p>
    <p>Date: <?= $outbound['flight_date'] ?></p>
    <p>Departure Time: <?= $outbound['departure_time'] ?></p>

    <h3>Return Flight</h3>
    <p>Route: <?= clean($return['route']) ?></p>
    <p>Date: <?= $return['flight_date'] ?></p>
    <p>Departure Time: <?= $return['departure_time'] ?></p>

    <h3>Passenger Manifest</h3>
    <table border="1" cellpadding="10">
        <tr><th>First Name</th><th>Last Name</th></tr>
        <?php for ($i = 1; $i <= $seats; $i++): ?>
            <tr>
                <td><?= clean($_POST["first_name_$i"]) ?></td>
                <td><?= clean($_POST["last_name_$i"]) ?></td>
            </tr>
        <?php endfor; ?>
    </table>

    <br><a href="index.php">Home</a>

    </body>
    </html>
    <?php
    exit;
}

// -------------------------------
// STEP 1: Show passenger form
// -------------------------------
$flight_id = (int) $_POST['flight_id'];
$return_flight_id = (int) $_POST['return_flight_id'];
$seats = (int) $_POST['seats'];

$stmt = $mysqli->prepare("SELECT * FROM flights WHERE id = ?");
$stmt->bind_param("i", $flight_id);
$stmt->execute();
$outbound = $stmt->get_result()->fetch_assoc();

$stmt->bind_param("i", $return_flight_id);
$stmt->execute();
$return = $stmt->get_result()->fetch_assoc();

if (!$outbound || !$return) {
    die("Invalid flight selection.");
}

?>
<html>
<head>
    <title>Passenger Information</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<h2>Passenger Information</h2>

<h3>Selected Outbound Flight</h3>
<p>Route: <?= clean($outbound['route']) ?></p>
<p>Date: <?= $outbound['flight_date'] ?></p>
<p>Departure Time: <?= $outbound['departure_time'] ?></p>

<h3>Selected Return Flight</h3>
<p>Route: <?= clean($return['route']) ?></p>
<p>Date: <?= $return['flight_date'] ?></p>
<p>Departure Time: <?= $return['departure_time'] ?></p>

<form action="bookflight.php" method="POST">
    <input type="hidden" name="flight_id" value="<?= $flight_id ?>">
    <input type="hidden" name="return_flight_id" value="<?= $return_flight_id ?>">
    <input type="hidden" name="seats" value="<?= $seats ?>">
    <input type="hidden" name="confirm_booking" value="1">

    <?php for ($i = 1; $i <= $seats; $i++): ?>
        <h3>Passenger <?= $i ?></h3>
        <label>First Name:</label><br>
        <input type="text" name="first_name_<?= $i ?>" required><br><br>

        <label>Last Name:</label><br>
        <input type="text" name="last_name_<?= $i ?>" required><br><br>
    <?php endfor; ?>

    <button type="submit">Confirm Booking</button>
</form>

<br>
<a href="viewflights.php">Back to Flights</a>

</body>
</html>
