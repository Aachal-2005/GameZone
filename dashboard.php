
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];
$username = htmlspecialchars($_SESSION["username"] ?? "Gamer");

$stmt = $conn->prepare(
    "SELECT total_points, games_played FROM users WHERE id = ?"
);
$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user) {
    die("User account not found.");
}

$totalPoints = (int)$user["total_points"];
$gamesPlayed = (int)$user["games_played"];

// Fetch Games
$games = $conn->query(
    "SELECT id, game_name, description, game_category, game_mode
     FROM games
     WHERE status = 'active'
     ORDER BY id ASC"
);

if (!$games) {
    die("Games Query Error: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>GameZone Dashboard</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
* {
    box-sizing: border-box;
}

body {
    background: #090b18;
    color: white;
    font-family: Arial, sans-serif;
}

.dashboard {
    max-width: 1200px;
    margin: auto;
    padding: 35px 20px;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header h1 {
    color: #b58aff;
    margin-bottom: 8px;
}

.logout, .play-btn {
    display: inline-block;
    padding: 12px 20px;
    background: linear-gradient(90deg,#7c3aed,#2563eb);
    color: white;
    text-decoration: none;
    border-radius: 8px;
}

.stats, .games {
    display: grid;
    grid-template-columns: repeat(auto-fit,minmax(220px,1fr));
    gap: 20px;
    margin: 30px 0;
}

.card {
    background: #171a31;
    padding: 24px;
    border: 1px solid #343653;
    border-radius: 12px;
    transition: 0.3s;
}

.card:hover {
    transform: translateY(-5px);
    border-color: #9b65ff;
}

.card h2 {
    color: #b58aff;
    margin-top: 12px;
}

.card h3 {
    color: #c4a2ff;
    margin-bottom: 12px;
}

.card p {
    color: #c4c4d5;
    line-height: 1.6;
    margin-bottom: 8px;
}

.play-btn {
    margin-top: 15px;
}

.empty-message {
    background: #171a31;
    padding: 25px;
    border-radius: 10px;
    color: #ffb4b4;
}

@media(max-width:600px) {
    .dashboard {
        padding: 20px 12px;
    }
}
</style>
</head>

<body>

<div class="dashboard">

    <div class="header">
        <div>
            <h1>🎮 GameZone</h1>
            <p>Welcome back, <?= $username ?>!</p>
        </div>

        <a href="../logout.php" class="logout">Logout</a>
    </div>

    <div class="stats">

        <div class="card">
            <p>Total Points</p>
            <h2><?= $totalPoints ?></h2>
        </div>

        <div class="card">
            <p>Games Played</p>
            <h2><?= $gamesPlayed ?></h2>
        </div>

    </div>

    <h2>🎯 Available Games</h2>

    <?php if ($games->num_rows > 0): ?>

        <div class="games">

            <?php while ($game = $games->fetch_assoc()): ?>

                <div class="card">

                    <h3>
                        🎮 <?= htmlspecialchars($game["game_name"]) ?>
                    </h3>

                    <p>
                        <?= htmlspecialchars($game["description"] ?? "Enjoy this exciting game!") ?>
                    </p>

                    <p>
                        Category:
                        <?= htmlspecialchars($game["game_category"] ?? "General") ?>
                    </p>

                    <p>
                        Mode:
                        <?= htmlspecialchars($game["game_mode"] ?? "Single") ?>
                    </p>

                    <a class="play-btn"
                       href="../games/play.php?id=<?= (int)$game["id"] ?>">
                        Play Now
                    </a>

                </div>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-message">
            No games available. Please check your games database.
        </div>

    <?php endif; ?>

</div>

</body>
</html>
