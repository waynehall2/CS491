<?php
require_once("database.php");

function cleanOutput($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}

$selected_date = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["flight_date"])) {
    $selected_date = $_POST["flight_date"];

    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $selected_date)) {
        die("Invalid date selected.");
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>View Flights</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body>

<h2>Search Available Flights</h2>

<form action="viewflights.php" method="POST">
    <label>Select Departure Date:</label>
    <input type="date" name="flight_date" value="<?php echo cleanOutput($selected_date); ?>" required>
    <button type="submit">Search Flights</button>
</form>

<br>

<?php
if (!empty($selected_date)) {

    echo "<h3>Available Outbound Flights for " . cleanOutput($selected_date) . "</h3>";

    $route = "COS-SAT";

    $sql = "SELECT id, route, flight_date, departure_time, seats_available, status
            FROM flights
            WHERE route = ?
            AND flight_date = ?
            ORDER BY departure_time";

    $stmt = $mysqli->prepare($sql);
    $stmt->bind_param("ss", $route, $selected_date);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {

        echo "<table border='1' cellpadding='10'>";
        echo "<tr>
                <th>Flight ID</th>
                <th>Route</th>
                <th>Date</th>
                <th>Departure Time</th>
                <th>Seats Available</th>
                <th>Status</th>
                <th>Book Round Trip</th>
              </tr>";

        while ($row = $result->fetch_assoc()) {

            echo "<tr>";
            echo "<td>" . cleanOutput($row["id"]) . "</td>";
            echo "<td>" . cleanOutput($row["route"]) . "</td>";
            echo "<td>" . cleanOutput($row["flight_date"]) . "</td>";
            echo "<td>" . cleanOutput($row["departure_time"]) . "</td>";
            echo "<td>" . cleanOutput($row["seats_available"]) . "</td>";
            echo "<td>" . cleanOutput($row["status"]) . "</td>";
            echo "<td>";

            if ((int)$row["seats_available"] > 0) {

                $return_route = "SAT-COS";
                $outbound_date = $row["flight_date"];

                $return_sql = "SELECT id, route, flight_date, departure_time, seats_available
                               FROM flights
                               WHERE route = ?
                               AND flight_date > ?
                               AND seats_available > 0
                               ORDER BY flight_date, departure_time";

                $return_stmt = $mysqli->prepare($return_sql);
                $return_stmt->bind_param("ss", $return_route, $outbound_date);
                $return_stmt->execute();
                $return_result = $return_stmt->get_result();

                if ($return_result->num_rows > 0) {

                    echo "<form action='bookflight.php' method='POST'>";
                    echo "<input type='hidden' name='flight_id' value='" . cleanOutput($row["id"]) . "'>";

                    echo "<label>Seats:</label><br>";
                    echo "<input type='number' name='seats' min='1' max='" . cleanOutput(min(5, $row["seats_available"])) . "' required>";

                    echo "<br><br>";
                    echo "<label>Return Flight:</label><br>";
                    echo "<select name='return_flight_id' required>";

                    while ($return = $return_result->fetch_assoc()) {
                        echo "<option value='" . cleanOutput($return["id"]) . "'>";
                        echo cleanOutput($return["route"]) . " - " .
                             cleanOutput($return["flight_date"]) . " - " .
                             cleanOutput($return["departure_time"]) . " - Seats: " .
                             cleanOutput($return["seats_available"]);
                        echo "</option>";
                    }

                    echo "</select>";
                    echo "<br><br>";
                    echo "<button type='submit'>Book Round Trip</button>";
                    echo "</form>";

                } else {
                    echo "No return flights available.";
                }

                $return_stmt->close();

            } else {
                echo "No seats available.";
            }

            echo "</td>";
            echo "</tr>";
        }

        echo "</table>";

    } else {
        echo "<p>No outbound flights found for this date.</p>";
    }

    $stmt->close();
}
?>

<br>
<a href="index.php">Home</a>

</body>
</html>
