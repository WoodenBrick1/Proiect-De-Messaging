<?php
const MAXLENGTH = 30;

$denumireProiect = 'Messaging app';
$autor = "Roscovan Constantin";
$grupa = "AAW-231";
$descriere = "un sistem ce are scopul de a menaja un site unde utilizatorii pot sa transmite mesaje in chat-rooms";
$utlizatori = "Logged-in users, not Logged-in users, admin, ";
$entitati = "user, chat-room, mesaje";

session_start();
$_SESSION["role"] = isset($_SESSION["user_id"]) ? "user" : "guest";

?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title><?= $denumireProiect ?></title>
    <link rel="stylesheet" href="styles/universal.css">
    <link rel="stylesheet" href="styles/index.css">
</head>

<body>
   <?php include './components/header.php' ?>
    <main>
        <h1 id="title"><?= $denumireProiect ?></h1>


        <div id="carousel">
            <button id="left-button"><</button>
            <button id="right-button">></button>

            <div id="dot-container">

            </div>
        </div>
    </main>

    <script src="./scripts/universal.js"></script>
    <script src="./scripts/index.js"></script>
    <script src="./scripts/carousel.js"></script>

    <?php include './components/footer.php' ?>
</body>

</html>