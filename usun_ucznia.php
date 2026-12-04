
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: index.php");
    exit();
}

require_once("dbconnect.php");

$connection = mysqli_connect($host, $user, $password, $dbname);

if (!$connection) {
    die("Błąd połączenia z bazą danych.");
}

$id = (int)$_GET['id_ucznia'];

$query = "
    SELECT klasa.wychowawca
    FROM uczen
    JOIN klasa ON klasa.id = uczen.id_klasy
    WHERE uczen.id = $id
";

$result = mysqli_query($connection, $query);
$row = mysqli_fetch_assoc($result);

if (!$row || $row['wychowawca'] != $_SESSION['login']) {
    die("BRAK UPRAWNIEŃ!");
}

$query = "DELETE FROM uczen WHERE id = $id";

if (mysqli_query($connection, $query)) {
    header("Location: index.php");
    exit();
} else {
    echo "Błąd usuwania ucznia.";
}

mysqli_close($connection);
?>
