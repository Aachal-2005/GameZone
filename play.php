
<?php
session_start();
require_once "../config/database.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: ../player/dashboard.php");
    exit();
}

$userId = (int)$_SESSION["user_id"];
$gameId = (int)$_GET["id"];

$stmt = $conn->prepare(
    "SELECT * FROM games WHERE id = ? AND status = 'active' LIMIT 1"
);
$stmt->bind_param("i", $gameId);
$stmt->execute();

$game = $stmt->get_result()->fetch_assoc();

if (!$game) {
    die("Game not found or inactive.");
}

$gameName = trim($game["game_name"]);

$gameTypes = [
    "subway runner"      => "subway",
    "temple adventure"   => "temple",
    "candy crush puzzle" => "candy",
    "arrow escape"       => "arrow",
    "car racing"         => "car",
    "carrom board"       => "carrom",
    "chess master"       => "chess",
    "ludo battle"        => "ludo",
    "bubble shooter"     => "bubble",
    "2048 puzzle"        => "2048"
];

$gameType = "unknown";
$normalizedName = strtolower($gameName);

foreach ($gameTypes as $name => $type) {
    if (strpos($normalizedName, $name) !== false) {
        $gameType = $type;
        break;
    }
}

$jsFile = "";

if ($gameType === "subway") {
    $jsFile = "../assets/js/subway-runner.js";
} elseif ($gameType === "temple") {
    $jsFile = "../assets/js/temple-adventure.js";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($gameName) ?> - GameZone</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #101827;
    color: white;
    font-family: Arial, sans-serif;
    min-height: 100vh;
}

.header {
    min-height: 65px;
    padding: 0 25px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: #17243a;
}

.header h2 {
    color: #f5b942;
}

.header a {
    color: white;
    text-decoration: none;
    background: #34445e;
    padding: 10px 18px;
    border-radius: 7px;
}

.game-container {
    width: 100%;
    max-width: 1000px;
    margin: 25px auto;
    padding: 0 15px;
}

.game-title {
    text-align: center;
    margin-bottom: 15px;
}

.game-title h1 {
    color: #f5b942;
    margin-bottom: 7px;
}

.game-screen {
    position: relative;
    width: 100%;
    height: 550px;
    overflow: hidden;
    background: #17243a;
    border: 3px solid #f5b942;
    border-radius: 12px;
}

#gameCanvas {
    display: block;
    width: 100%;
    height: 100%;
    touch-action: manipulation;
}

.hud {
    position: absolute;
    top: 15px;
    left: 15px;
    right: 15px;
    display: flex;
    justify-content: space-between;
    z-index: 5;
    pointer-events: none;
}

.hud div {
    background: rgba(0,0,0,.7);
    padding: 10px 18px;
    border-radius: 8px;
    font-weight: bold;
}

.overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    background: rgba(0,0,0,.82);
    z-index: 10;
    text-align: center;
    padding: 20px;
}

.overlay h2 {
    font-size: 32px;
    color: #f5b942;
    margin-bottom: 12px;
}

.overlay p {
    margin-bottom: 20px;
}

.game-btn {
    border: none;
    background: #f5b942;
    color: #17243a;
    padding: 12px 28px;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.controls {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-top: 18px;
    flex-wrap: wrap;
}

.control-btn {
    background: #263b59;
    color: white;
    border: 1px solid #f5b942;
    padding: 12px 22px;
    border-radius: 8px;
    font-size: 16px;
    cursor: pointer;
}

.control-btn:active {
    background: #f5b942;
    color: #17243a;
}

@media(max-width:600px) {
    .game-screen {
        height: 450px;
    }

    .header {
        padding: 0 12px;
    }
}
</style>
</head>

<body>

<header class="header">
    <h2>🎮 GameZone</h2>
    <a href="../player/dashboard.php">Back to Dashboard</a>
</header>

<div class="game-container">

    <div class="game-title">
        <h1><?= htmlspecialchars($gameName) ?></h1>
        <p>Enjoy your game!</p>
    </div>

    <div class="game-screen">

        <canvas id="gameCanvas"></canvas>

        <div class="hud">
            <div>Score: <span id="score">0</span></div>
            <div>Coins: <span id="coins">0</span></div>
        </div>

        <div class="overlay" id="startScreen">
            <h2><?= htmlspecialchars($gameName) ?></h2>
            <p id="instructions">Press Start Game to begin!</p>
            <button type="button" class="game-btn" id="startBtn">
                Start Game
            </button>
        </div>

        <div class="overlay" id="gameOverScreen" style="display:none;">
            <h2>Game Over!</h2>
            <p>Your Score: <span id="finalScore">0</span></p>
            <p>Your Coins: <span id="finalCoins">0</span></p>
            <button type="button" class="game-btn" id="restartBtn">
                Play Again
            </button>
        </div>

    </div>

    <div class="controls">
        <button type="button" class="control-btn" id="leftBtn">⬅ Left</button>
        <button type="button" class="control-btn" id="jumpBtn">⬆ Action</button>
        <button type="button" class="control-btn" id="rightBtn">Right ➡</button>
        <button type="button" class="control-btn" id="slideBtn">⬇ Down</button>
    </div>

</div>

<?php if ($gameType === "subway" || $gameType === "temple"): ?>

<script type="module">
const gameType = <?= json_encode($gameType) ?>;
const jsFile = <?= json_encode($jsFile) ?>;

console.log("Game Type:", gameType);
console.log("Loading:", jsFile);

import(jsFile)
    .then(() => {
        console.log(gameType + " loaded successfully");
    })
    .catch(error => {
        console.error("Game loading failed:", error);

        document.getElementById("instructions").textContent =
            "Game loading failed. Check Console (F12).";
    });
</script>

<?php elseif ($gameType !== "unknown"): ?>

<script>
(() => {
"use strict";

const TYPE = <?= json_encode($gameType) ?>;

const canvas = document.getElementById("gameCanvas");
const ctx = canvas.getContext("2d");

const scoreEl = document.getElementById("score");
const coinsEl = document.getElementById("coins");
const startScreen = document.getElementById("startScreen");
const overScreen = document.getElementById("gameOverScreen");
const startBtn = document.getElementById("startBtn");
const restartBtn = document.getElementById("restartBtn");

const leftBtn = document.getElementById("leftBtn");
const rightBtn = document.getElementById("rightBtn");
const jumpBtn = document.getElementById("jumpBtn");
const downBtn = document.getElementById("slideBtn");

const instructions = document.getElementById("instructions");

const W = 900;
const H = 550;

canvas.width = W;
canvas.height = H;

let score = 0;
let coins = 0;
let running = false;
let animation = null;
let lastTime = 0;
let elapsed = 0;

let player = {};
let objects = [];
let grid = [];
let selected = null;
let keys = {};

const random = n => Math.floor(Math.random() * n);

function updateHUD() {
    scoreEl.textContent = score;
    coinsEl.textContent = coins;
}

function text(value, x, y, size = 25, color = "white") {
    ctx.fillStyle = color;
    ctx.font = `bold ${size}px Arial`;
    ctx.textAlign = "center";
    ctx.fillText(value, x, y);
}

function rect(x, y, w, h, color, radius = 8) {
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.roundRect(x, y, w, h, radius);
    ctx.fill();
}

function circle(x, y, radius, color) {
    ctx.fillStyle = color;
    ctx.beginPath();
    ctx.arc(x, y, radius, 0, Math.PI * 2);
    ctx.fill();
}

function finishGame() {
    if (!running) return;

    running = false;

    document.getElementById("finalScore").textContent = score;
    document.getElementById("finalCoins").textContent = coins;

    overScreen.style.display = "flex";
}

function addScore(value) {
    score += value;
    updateHUD();
}

/* INITIALIZE */

function initGame() {
    score = 0;
    coins = 0;
    elapsed = 0;
    objects = [];
    selected = null;
    keys = {};

    player = {
        x: 450,
        y: 460,
        position: 0
    };

    if (TYPE === "candy") {
        grid = Array.from({length:8}, () =>
            Array.from({length:8}, () => random(6))
        );
        clearCandyMatches();
    }

    if (TYPE === "2048") {
        grid = Array.from({length:4}, () => [0,0,0,0]);
        add2048();
        add2048();
    }

    if (TYPE === "chess") {
        grid = [
            ["♜","♞","♝","♛","♚","♝","♞","♜"],
            ["♟","♟","♟","♟","♟","♟","♟","♟"],
            ["","","","","","","",""],
            ["","","","","","","",""],
            ["","","","","","","",""],
            ["","","","","","","",""],
            ["♙","♙","♙","♙","♙","♙","♙","♙"],
            ["♖","♘","♗","♕","♔","♗","♘","♖"]
        ];
    }

    if (TYPE === "carrom") {
        player = {x:450,y:440};
        objects = [
            {x:450,y:275,r:14,color:"#f5b942"},
            {x:420,y:275,r:13,color:"#e74c3c"},
            {x:480,y:275,r:13,color:"#e74c3c"},
            {x:450,y:245,r:13,color:"white"},
            {x:450,y:305,r:13,color:"white"}
        ];
    }

    if (TYPE === "bubble") {
        player = {x:450,y:490};
        for (let r=0;r<5;r++) {
            for (let c=0;c<10;c++) {
                objects.push({
                    x:100+c*78+(r%2)*30,
                    y:100+r*48,
                    color:["#ff5d73","#ffe45e","#55d6be","#a78bfa"][random(4)],
                    r:19
                });
            }
        }
    }

    if (TYPE === "ludo") {
        player = {position:0};
    }

    updateHUD();
}

function startGame() {
    if (animation) cancelAnimationFrame(animation);

    initGame();
    running = true;

    startScreen.style.display = "none";
    overScreen.style.display = "none";

    lastTime = performance.now();
    animation = requestAnimationFrame(loop);
}

/* MAIN LOOP */

function loop(time) {
    if (!running) return;

    const delta = Math.min((time-lastTime)/1000,0.05);
    lastTime = time;
    elapsed += delta;

    ctx.clearRect(0,0,W,H);

    if (TYPE === "candy") drawCandy();
    if (TYPE === "arrow") updateArrow(delta);
    if (TYPE === "car") updateCar(delta);
    if (TYPE === "carrom") drawCarrom();
    if (TYPE === "chess") drawChess();
    if (TYPE === "ludo") drawLudo();
    if (TYPE === "bubble") updateBubble(delta);
    if (TYPE === "2048") draw2048();

    if (TYPE === "arrow" || TYPE === "car") {
        score += Math.floor(delta*10);
        updateHUD();
    }

    animation = requestAnimationFrame(loop);
}

/* CANDY CRUSH */

const candyColors = [
    "#ff5577","#ffe45e","#a78bfa",
    "#55d6be","#ff9f43","#8be05d"
];

function clearCandyMatches() {
    let changed = true;

    while (changed) {
        changed = false;

        for (let r=0;r<8;r++) {
            for (let c=0;c<8;c++) {
                if (c>=2 &&
                    grid[r][c]===grid[r][c-1] &&
                    grid[r][c]===grid[r][c-2]) {
                    grid[r][c]=random(6);
                    changed=true;
                }

                if (r>=2 &&
                    grid[r][c]===grid[r-1][c] &&
                    grid[r][c]===grid[r-2][c]) {
                    grid[r][c]=random(6);
                    changed=true;
                }
            }
        }
    }
}

function drawCandy() {
    rect(100,65,700,420,"#30164f",15);

    for (let r=0;r<8;r++) {
        for (let c=0;c<8;c++) {
            const x=120+c*82;
            const y=82+r*82;

            rect(x,y,77,77,candyColors[grid[r][c]],12);

            if (selected && selected.r===r && selected.c===c) {
                ctx.strokeStyle="white";
                ctx.lineWidth=5;
                ctx.strokeRect(x+2,y+2,73,73);
            }
        }
    }

    text("SWAP ADJACENT CANDIES - MATCH 3!",450,35,22);
}

function getCandyMatches() {
    const found = new Set();

    for (let r=0;r<8;r++) {
        for (let c=0;c<6;c++) {
            if (grid[r][c]===grid[r][c+1] &&
                grid[r][c]===grid[r][c+2]) {
                let k=c;
                while (k<8 && grid[r][k]===grid[r][c]) {
                    found.add(`${r},${k++}`);
                }
            }
        }
    }

    for (let c=0;c<8;c++) {
        for (let r=0;r<6;r++) {
            if (grid[r][c]===grid[r+1][c] &&
                grid[r][c]===grid[r+2][c]) {
                let k=r;
                while (k<8 && grid[k][c]===grid[r][c]) {
                    found.add(`${k++},${c}`);
                }
            }
        }
    }

    return [...found];
}

function removeCandyMatches() {
    const matches=getCandyMatches();
    if (!matches.length) return;

    addScore(matches.length*10);
    coins+=Math.floor(matches.length/3);

    matches.forEach(pos=>{
        const [r,c]=pos.split(",").map(Number);
        grid[r][c]=null;
    });

    for (let c=0;c<8;c++) {
        const values=[];
        for (let r=7;r>=0;r--) {
            if (grid[r][c]!==null) values.push(grid[r][c]);
        }
        while(values.length<8) values.push(random(6));
        for (let r=7;r>=0;r--) grid[r][c]=values[7-r];
    }

    updateHUD();

    setTimeout(()=>{
        if (running) removeCandyMatches();
    },120);
}

function candyClick(x,y) {
    const c=Math.floor((x-120)/82);
    const r=Math.floor((y-82)/82);

    if (r<0 || r>=8 || c<0 || c>=8) return;

    if (!selected) {
        selected={r,c};
        return;
    }

    const old=selected;
    selected=null;

    if (Math.abs(old.r-r)+Math.abs(old.c-c)!==1) {
        selected={r,c};
        return;
    }

    const temp=grid[r][c];
    grid[r][c]=grid[old.r][old.c];
    grid[old.r][old.c]=temp;

    if (!getCandyMatches().length) {
        grid[old.r][old.c]=grid[r][c];
        grid[r][c]=temp;
        return;
    }

    removeCandyMatches();
}

/* ARROW ESCAPE */

function updateArrow(delta) {
    rect(100,50,700,470,"#172f46",10);

    if (keys.ArrowLeft) player.x-=300*delta;
    if (keys.ArrowRight) player.x+=300*delta;

    player.x=Math.max(125,Math.min(775,player.x));

    if (Math.random()<delta*1.4) {
        objects.push({
            x:150+random(600),
            y:40,
            size:30,
            speed:180+score*0.2
        });
    }

    objects.forEach(o=>{
        o.y+=o.speed*delta;
        rect(o.x,o.y,o.size,o.size,"#ff5263",5);

        if (Math.abs(o.x-player.x)<30 &&
            Math.abs(o.y-450)<30) finishGame();
    });

    objects=objects.filter(o=>o.y<550);

    circle(player.x,450,22,"#ffe45e");
    text("DODGE THE FALLING OBSTACLES",450,35,23);
}

/* CAR RACING */

function updateCar(delta) {
    rect(210,0,480,550,"#333b49",5);

    ctx.setLineDash([25,25]);
    ctx.strokeStyle="#f5b942";
    ctx.lineWidth=5;
    ctx.beginPath();
    ctx.moveTo(450,0);
    ctx.lineTo(450,550);
    ctx.stroke();
    ctx.setLineDash([]);

    if (keys.ArrowLeft) player.x-=280*delta;
    if (keys.ArrowRight) player.x+=280*delta;

    player.x=Math.max(245,Math.min(655,player.x));

    if (Math.random()<delta*1.2) {
        objects.push({
            x:260+random(4)*100,
            y:-70,
            speed:250+score*0.2
        });
    }

    objects.forEach(o=>{
        o.y+=o.speed*delta;
        rect(o.x-22,o.y-35,44,70,"#ff5252",9);

        if (Math.abs(o.x-player.x)<42 &&
            Math.abs(o.y-460)<65) finishGame();
    });

    objects=objects.filter(o=>o.y<620);

    rect(player.x-22,425,44,70,"#43d9ff",9);
    text("CAR RACING",450,35,24);
}

/* CARROM */

function drawCarrom() {
    rect(100,45,700,470,"#a66a32",15);
    rect(125,70,650,420,"#e7bd7d",8);

    [[155,100],[745,100],[155,460],[745,460]].forEach(([x,y])=>{
        circle(x,y,22,"#21160d");
    });

    circle(450,280,85,"#b37b42");

    objects.forEach(o=>circle(o.x,o.y,o.r,o.color));
    circle(player.x,player.y,18,"#252525");

    text("CLICK ON BOARD TO STRIKE",450,35,22);
}

function strikeCarrom(x,y) {
    const dx=x-player.x;
    const dy=y-player.y;
    const distance=Math.sqrt(dx*dx+dy*dy)||1;

    objects.forEach(o=>{
        o.x+=(dx/distance)*60;
        o.y+=(dy/distance)*60;

        if (o.x<180 || o.x>720 || o.y<120 || o.y>440) {
            o.x=450;
            o.y=275;
            addScore(20);
            coins++;
        }
    });

    player.x=450;
    player.y=440;
}

/* CHESS - BASIC TWO PLAYER */

function drawChess() {
    const size=55;
    const startX=230;
    const startY=55;

    for (let r=0;r<8;r++) {
        for (let c=0;c<8;c++) {
            rect(
                startX+c*size,
                startY+r*size,
                size,size,
                (r+c)%2===0?"#f0d9b5":"#9b704c",
                0
            );

            text(
                grid[r][c],
                startX+c*size+27,
                startY+r*size+39,
                36,
                r<2?"#17243a":"#ffffff"
            );
        }
    }

    text("TWO PLAYER CHESS",450,35,22);
}

function chessClick(x,y) {
    const c=Math.floor((x-230)/55);
    const r=Math.floor((y-55)/55);

    if (r<0 || r>7 || c<0 || c>7) return;

    if (!selected) {
        if (grid[r][c]) selected={r,c};
        return;
    }

    const piece=grid[selected.r][selected.c];

    if (selected.r!==r || selected.c!==c) {
        if (grid[r][c]) {
            addScore(10);
            coins++;
        }

        grid[r][c]=piece;
        grid[selected.r][selected.c]="";
    }

    selected=null;
}

/* LUDO */

function drawLudo() {
    rect(140,45,620,460,"#f6e7c8",15);

    rect(160,65,250,170,"#e74c3c",12);
    rect(490,65,250,170,"#28a9e0",12);
    rect(160,315,250,170,"#38b66c",12);
    rect(490,315,250,170,"#f1c40f",12);

    rect(375,225,150,100,"white",10);

    text("LUDO",450,280,35,"#17243a");
    text("Red",280,150,25);
    text("Blue",615,150,25);
    text("Green",280,400,25,"#17243a");
    text("Yellow",615,400,25,"#17243a");

    text("YOUR POSITION: "+player.position,450,530,20);
}

function rollLudo() {
    const dice=random(6)+1;

    if (dice===6 || player.position>0) {
        player.position+=dice;
        addScore(dice*10);

        if (player.position>=30) {
            player.position=0;
            coins+=5;
        }
    }

    instructions.textContent="Dice: "+dice;
    updateHUD();
}

/* BUBBLE SHOOTER */

function updateBubble(delta) {
    rect(60,55,780,470,"#17243a",10);

    objects.forEach(o=>circle(o.x,o.y,o.r,o.color));

    circle(player.x,490,20,"#ffe45e");
    circle(player.x,470,15,"#ff5577");

    if (keys.ArrowLeft) player.x-=250*delta;
    if (keys.ArrowRight) player.x+=250*delta;

    player.x=Math.max(90,Math.min(810,player.x));

    text("MOVE AND CLICK TO SHOOT",450,35,22);
}

function shootBubble() {
    const target=objects.find(o=>Math.abs(o.x-player.x)<45);

    if (target) {
        const color=target.color;

        const same=objects.filter(o=>
            o.color===color &&
            Math.abs(o.x-target.x)<100 &&
            Math.abs(o.y-target.y)<100
        );

        if (same.length>=2) {
            same.forEach(o=>{
                const index=objects.indexOf(o);
                if (index!==-1) objects.splice(index,1);
            });

            addScore(same.length*20);
            coins++;
        } else {
            target.y+=35;
        }
    } else {
        addScore(5);
    }

    if (objects.length===0) {
        addScore(100);
        coins+=5;
        finishGame();
    }
}

/* 2048 */

function add2048() {
    const empty=[];

    for(let r=0;r<4;r++) {
        for(let c=0;c<4;c++) {
            if(grid[r][c]===0) empty.push({r,c});
        }
    }

    if(empty.length) {
        const p=empty[random(empty.length)];
        grid[p.r][p.c]=Math.random()<0.9?2:4;
    }
}

function draw2048() {
    rect(220,50,460,460,"#776e65",15);

    for(let r=0;r<4;r++) {
        for(let c=0;c<4;c++) {
            const x=235+c*107;
            const y=65+r*107;
            const v=grid[r][c];

            const colors={
                0:"#cdc1b4",2:"#eee4da",4:"#ede0c8",
                8:"#f2b179",16:"#f59563",32:"#f67c5f",
                64:"#f65e3b",128:"#edcf72",256:"#edcc61",
                512:"#edc850",1024:"#edc53f",2048:"#edc22e"
            };

            rect(x,y,96,96,colors[v]||"#3c3a32",7);

            if(v) text(v,x+48,y+61,v>=100?25:34,
                v<=4?"#776e65":"white");
        }
    }

    text("USE ARROW KEYS TO PLAY",450,35,20);
}

function move2048(direction) {
    const old=JSON.stringify(grid);

    for(let i=0;i<4;i++) {
        let line=[];

        for(let j=0;j<4;j++) {
            const r=direction==="up"?j:
                    direction==="down"?3-j:i;
            const c=direction==="left"?j:
                    direction==="right"?3-j:i;

            line.push(grid[r][c]);
        }

        let values=line.filter(v=>v!==0);

        for(let j=0;j<values.length-1;j++) {
            if(values[j]===values[j+1]) {
                values[j]*=2;
                addScore(values[j]);
                coins++;
                values.splice(j+1,1);
            }
        }

        while(values.length<4) values.push(0);

        for(let j=0;j<4;j++) {
            const r=direction==="up"?j:
                    direction==="down"?3-j:i;
            const c=direction==="left"?j:
                    direction==="right"?3-j:i;

            grid[r][c]=values[j];
        }
    }

    if(old!==JSON.stringify(grid)) add2048();

    if(!grid.some(row=>row.includes(0))) finishGame();
}

/* INPUT */

function canvasPosition(event) {
    const box=canvas.getBoundingClientRect();

    return {
        x:(event.clientX-box.left)*W/box.width,
        y:(event.clientY-box.top)*H/box.height
    };
}

canvas.addEventListener("click",event=>{
    if(!running) return;

    const p=canvasPosition(event);

    if(TYPE==="candy") candyClick(p.x,p.y);
    if(TYPE==="carrom") strikeCarrom(p.x,p.y);
    if(TYPE==="chess") chessClick(p.x,p.y);
    if(TYPE==="bubble") shootBubble();
});

document.addEventListener("keydown",event=>{
    if(!running) return;

    keys[event.key]=true;

    if(TYPE==="2048") {
        const moves={
            ArrowLeft:"left",
            ArrowRight:"right",
            ArrowUp:"up",
            ArrowDown:"down"
        };

        if(moves[event.key]) {
            event.preventDefault();
            move2048(moves[event.key]);
        }
    }

    if(TYPE==="ludo" && event.code==="Space") {
        event.preventDefault();
        rollLudo();
    }
});

document.addEventListener("keyup",event=>{
    keys[event.key]=false;
});

leftBtn.addEventListener("click",()=>{
    if(TYPE==="car" || TYPE==="arrow" || TYPE==="bubble") {
        player.x-=65;
    } else if(TYPE==="2048") {
        move2048("left");
    }
});

rightBtn.addEventListener("click",()=>{
    if(TYPE==="car" || TYPE==="arrow" || TYPE==="bubble") {
        player.x+=65;
    } else if(TYPE==="2048") {
        move2048("right");
    }
});

jumpBtn.addEventListener("click",()=>{
    if(TYPE==="ludo") rollLudo();
    if(TYPE==="bubble") shootBubble();
    if(TYPE==="2048") move2048("up");
});

downBtn.addEventListener("click",()=>{
    if(TYPE==="2048") move2048("down");
});

startBtn.addEventListener("click",startGame);
restartBtn.addEventListener("click",startGame);

const instructionText={
    candy:"Click two adjacent candies to match 3 or more.",
    arrow:"Use Left and Right arrows to dodge obstacles.",
    car:"Use Left and Right arrows to avoid other cars.",
    carrom:"Click on the board to strike the coins.",
    chess:"Select a piece and then select its destination.",
    ludo:"Click Action or press Space to roll the dice.",
    bubble:"Move left or right and click to shoot bubbles.",
    "2048":"Use arrow keys to combine equal numbers."
};

instructions.textContent=instructionText[TYPE]||"Press Start Game.";

})();
</script>

<?php else: ?>

<div style="text-align:center;padding:50px;color:white;">
    <h2>Game Not Configured</h2>
    <p>Please check the game name in your database.</p>
</div>

<?php endif; ?>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
