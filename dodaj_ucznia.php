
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
    SELECT uczen.*, klasa.wychowawca
    FROM uczen
    JOIN klasa ON klasa.id = uczen.id_klasy
    WHERE uczen.id = $id
";

$result = mysqli_query($connection, $query);
$row = mysqli_fetch_assoc($result);

if (!$row || $row['wychowawca'] != $_SESSION['login']) {
    die("BRAK UPRAWNIEŃ!");
}

if (isset($_POST['zapisz'])) {
    $imie = mysqli_real_escape_string($connection, $_POST['imie']);
    $nazwisko = mysqli_real_escape_string($connection, $_POST['nazwisko']);
    $srednia = (float)$_POST['srednia_ocen'];

    $query = "
        UPDATE uczen
        SET Imie='$imie',
            Nazwisko='$nazwisko',
            Srednia_ocen='$srednia'
        WHERE id=$id
    ";

    if (mysqli_query($connection, $query)) {
        header("Location: index.php");
        exit();
    }
}
?>


<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <title>Edytowanie ucznia</title>
</head>
<body>

<h2>EDYTOWANIE UCZNIA</h2>

<form method="post">
    <input type="text" name="imie" value="<?php echo htmlspecialchars($row['Imie']); ?>" required><br><br>
    <input type="text" name="nazwisko" value="<?php echo htmlspecialchars($row['Nazwisko']); ?>" required><br><br>
    <input type="number" step="0.01" name="srednia_ocen" value="<?php echo htmlspecialchars($row['Srednia_ocen']); ?>" required><br><br>
    <input type="submit" name="zapisz" value="ZAPISZ">
</form>

</body>
</html>
