<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <title>Dziennik szkolny</title>

    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <link rel="stylesheet" href="main.css">
</head>

<body>

    <form action="index.php" method="post">
        <select name="klasa" onchange="this.form.submit();">
            <option>WYBIERZ KLASĘ</option>
            <option>1a</option>
            <option>1b</option>
            <option>2a</option>
            <option>2b</option>
        </select>
    </form>



    <?php
session_start();

require_once("dbconnect.php");

$connection = mysqli_connect($host, $user, $password, $dbname);

if (!$connection) {
    die("Błąd połączenia z bazą danych.");
}

if (isset($_POST['wyloguj'])) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

if (isset($_POST['zaloguj'])) {
    $login = mysqli_real_escape_string($connection, $_POST['login']);
    $haslo = mysqli_real_escape_string($connection, $_POST['haslo']);

    $query = "SELECT Imie, Nazwisko FROM wychowawca WHERE Imie='$login' AND Nazwisko='$haslo'";
    $result = mysqli_query($connection, $query);

    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);

        session_regenerate_id(true);

        $_SESSION['login'] = $row['Imie'];
        $_SESSION['haslo'] = $row['Nazwisko'];
    } else {
        $blad = "ZŁE DANE LOGOWANIA";
    }
}
?>

<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="utf-8">
    <title>Dziennik szkolny</title>
    <link rel="stylesheet" href="main.css">
</head>
<body>

<?php

if (!isset($_SESSION['login'])) {
?>

<h2>LOGOWANIE DO DZIENNIKA</h2>

<form action="index.php" method="post">
    <input type="text" name="login" placeholder="LOGIN (IMIĘ)" required><br><br>
    <input type="password" name="haslo" placeholder="HASŁO (NAZWISKO)" required><br><br>
    <input type="submit" name="zaloguj" value="ZALOGUJ">
</form>

<?php
if (isset($blad)) {
    echo '<p style="color:red;">ZŁE DANE LOGOWANIA</p>';
}

} else {
?>

<h2>Witaj, <?php echo htmlspecialchars($_SESSION['login']); ?>!</h2>

<form action="index.php" method="post">
    <input type="submit" name="wyloguj" value="WYLOGUJ">
</form>

<br>

<form action="index.php" method="post">
    <select name="klasa" onchange="this.form.submit();">
        <option value="">WYBIERZ KLASĘ</option>

        <?php
        $query = "SELECT nazwa FROM klasa";
        $result = mysqli_query($connection, $query);

        while ($row = mysqli_fetch_assoc($result)) {
            $nazwa = htmlspecialchars($row['nazwa']);
            echo "<option value='$nazwa'>$nazwa</option>";
        }
        ?>
    </select>
</form>

<?php

if (isset($_POST['klasa']) && $_POST['klasa'] != "") {

    $klasa = mysqli_real_escape_string($connection, $_POST['klasa']);

    $query = "
        SELECT uczen.id, uczen.Imie, uczen.Nazwisko,
        uczen.Srednia_ocen, uczen.id_klasy, klasa.nazwa,
        klasa.wychowawca
        FROM uczen
        JOIN klasa ON klasa.id = uczen.id_klasy
        WHERE klasa.nazwa = '$klasa'
    ";

    $result = mysqli_query($connection, $query);

    if (!$result) {
        die("Błąd zapytania SQL: " . mysqli_error($connection));
    }

    $liczba_wierszy = mysqli_num_rows($result);

    if ($liczba_wierszy == 0) {
        echo '<p style="color:red;">Nie ma uczniów w tej klasie!</p>';
    } else {

        $pierwszy = mysqli_fetch_assoc($result);

        $id_klasy = $pierwszy['id_klasy'];
        $wychowawca = $pierwszy['wychowawca'];

        $czy_wychowawca = ($_SESSION['login'] == $wychowawca);

        echo "<h3>KLASA " . htmlspecialchars($klasa) . " - " . htmlspecialchars($wychowawca) . "</h3>";

        echo "<table border='1'>";

        echo "
        <tr>
            <th>Imię</th>
            <th>Nazwisko</th>
            <th>Średnia ocen</th>";

        if ($czy_wychowawca) {
            echo "
            <th>EDYTUJ</th>
            <th>KASUJ</th>";
        }

        echo "</tr>";

        $srednia_ocen = 0;
        $uczniowie = [];

        $uczniowie[] = $pierwszy;

        while ($row = mysqli_fetch_assoc($result)) {
            $uczniowie[] = $row;
        }

        foreach ($uczniowie as $row) {
            echo "<tr>";

            echo "<td>" . htmlspecialchars($row['Imie']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Nazwisko']) . "</td>";
            echo "<td>" . htmlspecialchars($row['Srednia_ocen']) . "</td>";

            if ($czy_wychowawca) {
                $id = $row['id'];

                echo "<td><a href='edytuj_ucznia.php?id_ucznia=$id'>EDYTUJ</a></td>";
                echo "<td><a href='usun_ucznia.php?id_ucznia=$id'>KASUJ</a></td>";
            }

            echo "</tr>";

            $srednia_ocen += $row['Srednia_ocen'];
        }

        echo "</table>";

        echo "<p>Średnia ocen klasy: " . round($srednia_ocen / $liczba_wierszy, 2) . "</p>";

        if ($czy_wychowawca) {
?>

<h3>DODAWANIE NOWEGO UCZNIA</h3>

<form action="dodaj_ucznia.php" method="post">
    <input type="text" name="imie" placeholder="IMIĘ" required><br><br>
    <input type="text" name="nazwisko" placeholder="NAZWISKO" required><br><br>
    <input type="number" step="0.01" name="srednia_ocen" placeholder="ŚREDNIA OCEN" required><br><br>
    <input type="hidden" name="id_klasy" value="<?php echo $id_klasy; ?>">
    <input type="submit" name="dodaj_ucznia" value="ZAPISZ">
</form>

<?php
        }
    }
}
}

mysqli_close($connection);
?>

</body>
</html>