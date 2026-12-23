<?php
session_start();
require_once "config/database.php";

$categories = ["All Games", "Arcade", "Adventure", "Puzzle", "Racing", "Board"];
$category = $_GET['category'] ?? 'All Games';
$mode = $_GET['mode'] ?? 'all';

if (!in_array($category, $categories, true)) {
    $category = 'All Games';
}
if (!in_array($mode, ['all', 'single', 'multiplayer'], true)) {
    $mode = 'all';
}

$sql = "SELECT * FROM games WHERE status = 'active'";
$params = [];
$types = "";

if ($category !== 'All Games') {
    $sql .= " AND game_category = ?";
    $params[] = $category;
    $types .= "s";
}
if ($mode !== 'all') {
    $sql .= " AND (game_mode = ? OR game_mode = 'both')";
    $params[] = $mode;
    $types .= "s";
}
$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$games = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameZone | Play. Compete. Win.</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="navbar">
    <div class="logo">🎮 Game<span>Zone</span></div>
    <nav>
        <a href="index.php" class="active">Home</a>
        <a href="#games">Games</a>
        <a href="#categories">Categories</a>
        <a href="player/leaderboard.php">Leaderboard</a>
    </nav>
    <div class="nav-buttons">
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="player/dashboard.php" class="login-btn">My Dashboard</a>
            <a href="logout.php" class="register-btn">Logout</a>
        <?php else: ?>
            <a href="login.php" class="login-btn">Login</a>
            <a href="register.php" class="register-btn">Sign Up</a>
        <?php endif; ?>
    </div>
</header>

<section class="hero">
    <div class="hero-content">
        <span class="hero-tag">WELCOME TO GAMEZONE</span>
        <h1>PLAY YOUR GAME.<br><span>RULE YOUR WORLD.</span></h1>
        <p>Discover exciting arcade games, challenging puzzles, racing adventures and multiplayer battles.</p>
        <div class="hero-buttons">
            <a href="#games" class="primary-btn">Explore Games</a>
            <a href="register.php" class="secondary-btn">Join GameZone</a>
        </div>
    </div>
    <div class="hero-image">
        <div class="game-circle">🎮</div>
        <div class="floating-icon icon-one">🏎️</div>
        <div class="floating-icon icon-two">🧩</div>
        <div class="floating-icon icon-three">🏆</div>
        <div class="floating-icon icon-four">🎯</div>
    </div>
</section>

<section class="categories" id="categories">
    <div class="section-heading">
        <div><span class="small-title">EXPLORE</span><h2>Game Categories</h2></div>
    </div>
    <div class="category-grid">
        <a href="index.php?category=Arcade" class="category-card"><span>🎮</span><h3>Arcade</h3></a>
        <a href="index.php?category=Adventure" class="category-card"><span>🏃</span><h3>Adventure</h3></a>
        <a href="index.php?category=Puzzle" class="category-card"><span>🧩</span><h3>Puzzle</h3></a>
        <a href="index.php?category=Racing" class="category-card"><span>🏎️</span><h3>Racing</h3></a>
        <a href="index.php?category=Board" class="category-card"><span>♟️</span><h3>Board Games</h3></a>
    </div>
</section>

<section class="games-section" id="games">
    <div class="section-heading">
        <div><span class="small-title">YOUR GAMING WORLD</span><h2><?= htmlspecialchars($category) ?></h2></div>
        <div class="filter-buttons">
            <a href="index.php" class="<?= $mode === 'all' ? 'selected' : '' ?>">All Games</a>
            <a href="index.php?mode=single" class="<?= $mode === 'single' ? 'selected' : '' ?>">Single Player</a>
            <a href="index.php?mode=multiplayer" class="<?= $mode === 'multiplayer' ? 'selected' : '' ?>">Multiplayer</a>
        </div>
    </div>
    <div class="games-grid">
        <?php if ($games->num_rows > 0): ?>
            <?php while ($game = $games->fetch_assoc()): ?>
                <div class="game-card">
                    <div class="game-cover">
                        <span class="game-emoji"><?php
                        $icons = [
                            'Subway Runner' => '🏃',
                            'Temple Adventure' => '🌴',
                            'Candy Crush Puzzle' => '🍬',
                            'Arrow Escape' => '🏹',
                            'Car Racing' => '🏎️',
                            'Carrom Board' => '🎱',
                            'Chess Master' => '♟️',
                            'Ludo Battle' => '🎲',
                            'Bubble Shooter' => '🫧',
                            '2048 Puzzle' => '🔢'
                        ];
                        echo $icons[$game['game_name']] ?? '🎮';
                        ?></span>
                        <span class="mode-label"><?php
                        echo $game['game_mode'] === 'both' ? 'Single + Multi' :
                            ($game['game_mode'] === 'single' ? 'Single Player' : 'Multiplayer');
                        ?></span>
                    </div>
                    <div class="game-info">
                        <span class="game-category"><?= htmlspecialchars($game['game_category']) ?></span>
                        <h3><?= htmlspecialchars($game['game_name']) ?></h3>
                        <p><?= htmlspecialchars($game['description']) ?></p>
                        <a href="games/play.php?id=<?= (int)$game['id'] ?>" class="play-btn">Play Now →</a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p class="no-games">No games available in this category.</p>
        <?php endif; ?>
    </div>
</section>

<footer>
    <div class="logo">🎮 Game<span>Zone</span></div>
    <p>Play. Compete. Win. Enjoy your gaming experience!</p>
    <p class="copyright">© <?= date('Y') ?> GameZone. All Rights Reserved.</p>
</footer>
</body>
</html>
<?php
$stmt->close();
$conn->close();
?>