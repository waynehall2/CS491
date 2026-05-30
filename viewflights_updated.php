<?php
require_once("database.php");

function cleanOutput($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$selected_date = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["flight_date"])) {
    $selected_date = trim($_POST["flight_date"]);

    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $selected_date)) {
        die("Invalid date selected.");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>View Flights</title>
    <link rel="stylesheet" href="css/style.css">

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 30px;
        }

        h2, h3 {
            color: #1f3c88;
        }

        form {
            margin-bottom: 20px;
        }

        input, select, button {
            padding: 8px;
            margin-top: 5px;
            margin-bottom: 10px;
        }

        button {
            cursor: pointer;
            font-weight: bold;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            margin-top: 15px;
        }

        th {
            background-color: #1f3c88;
            color: white;
        }

        th, td {
            border: 1px solid #cccccc;
            padding: 10px;
            text-align: left;
            vertical-align: top;
        }

        tr:nth-child(even) {
            background-color: #f5f5f5;
        }

        .flight-card {
            border: 1px solid #cccccc;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 8px;
            background-color: #fafafa;
        }

        .status {
            font-weight: bold;
        }

        .home-link {
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>

<body>

<h2>Search Available Flights</h2>

<form action="viewflights_updated.php" method="POST">
    <label>Select Departure Date:</label><br>
    <input type="date" name="flight_date" value="<?php echo cleanOutput($selected_date); ?>" required>
    <button type="submit">Search Flights</button>
</form>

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

    if ($result && $result->num_rows > 0) {

        while ($row = $result->fetch_assoc()) {

            echo "<div class='flight-card'>";
            echo "<h3>Outbound Flight #" . cleanOutput($row["id"]) . "</h3>";
            echo "<p><strong>Route:</strong> " . cleanOutput($row["route"]) . "</p>";
            echo "<p><strong>Date:</strong> " . cleanOutput($row["flight_date"]) . "</p>";
            echo "<p><strong>Departure Time:</strong> " . cleanOutput($row["departure_time"]) . "</p>";
            echo "<p><strong>Seats Available:</strong> " . cleanOutput($row["seats_available"]) . "</p>";
            echo "<p><strong>Status:</strong> <span class='status'>" . cleanOutput($row["status"]) . "</span></p>";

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

                if ($return_result && $return_result->num_rows > 0) {

                    echo "<form action='bookflight.php' method='POST'>";
                    echo "<input type='hidden' name='flight_id' value='" . cleanOutput($row["id"]) . "'>";

                    echo "<label><strong>Number of Seats:</strong></label><br>";
                    echo "<input type='number' name='seats' min='1' max='" . cleanOutput(min(5, (int)$row["seats_available"])) . "' required>";

                    echo "<br>";
                    echo "<label><strong>Select Return Flight:</strong></label><br>";
                    echo "<select name='return_flight_id' required>";

                    while ($return = $return_result->fetch_assoc()) {
                        echo "<option value='" . cleanOutput($return["id"]) . "'>";
                        echo cleanOutput($return["route"]) . " | " .
                             cleanOutput($return["flight_date"]) . " | " .
                             cleanOutput($return["departure_time"]) . " | Seats: " .
                             cleanOutput($return["seats_available"]);
                        echo "</option>";
                    }

                    echo "</select>";
                    echo "<br>";
                    echo "<button type='submit'>Book Round Trip</button>";
                    echo "</form>";

                } else {
                    echo "<p>No return flights available for this outbound flight.</p>";
                }

                $return_stmt->close();

            } else {
                echo "<p>No seats available for this flight.</p>";
            }

            echo "</div>";
        }

    } else {
        echo "<p>No outbound flights found for this date.</p>";
    }

    $stmt->close();
}
?>

<a class="home-link" href="index.php">Home</a>

</body>
</html>
