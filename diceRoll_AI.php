<?php
declare(strict_types=1);

/* ---------- Game data ---------- */

const FACE_SINGULAR = [1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four', 5 => 'five', 6 => 'six'];
const FACE_PLURAL   = [1 => 'ones', 2 => 'twos', 3 => 'threes', 4 => 'fours', 5 => 'fives', 6 => 'sixes'];

// Craps nicknames for each total
const SCORE_NICKNAMES = [
    2  => 'Snake eyes!',
    3  => 'Loose deuce!',
    5  => 'Fever five!',
    7  => 'Natural!',
    9  => 'Nina!',
    11 => 'Yo-leven!',
    12 => 'Boxcars!',
];

// Which of the 9 grid cells hold a pip for each face
const PIP_CELLS = [
    1 => [5],
    2 => [1, 9],
    3 => [1, 5, 9],
    4 => [1, 3, 7, 9],
    5 => [1, 3, 5, 7, 9],
    6 => [1, 3, 4, 6, 7, 9],
];

/* ---------- Functions (return data, no echo) ---------- */

function rollDie(): int
{
    return random_int(1, 6);
}

function describeRoll(int $die1, int $die2): string
{
    if ($die1 === $die2) {
        return 'Double ' . FACE_PLURAL[$die1];
    }
    return ucfirst(FACE_SINGULAR[$die1]) . ' and ' . FACE_SINGULAR[$die2];
}

function renderDie(int $face): string
{
    $cells = '';
    for ($i = 1; $i <= 9; $i++) {
        $cells .= in_array($i, PIP_CELLS[$face], true) ? '<span class="pip"></span>' : '<span></span>';
    }
    return '<div class="die" role="img" aria-label="' . FACE_SINGULAR[$face] . '">' . $cells . '</div>';
}

function playRound(int $number): array
{
    $d1 = rollDie();
    $d2 = rollDie();
    $score = $d1 + $d2;

    return [
        'number'      => $number,
        'dice'        => [$d1, $d2],
        'score'       => $score,
        'isDouble'    => $d1 === $d2,
        'description' => describeRoll($d1, $d2),
        'nickname'    => SCORE_NICKNAMES[$score] ?? null,
    ];
}

/* ---------- Run the game ---------- */

// Let the player choose 1-20 rolls (default 5), validated
$totalRolls = filter_input(INPUT_GET, 'rolls', FILTER_VALIDATE_INT, [
    'options' => ['default' => 5, 'min_range' => 1, 'max_range' => 20],
]);

$rounds = [];
for ($i = 1; $i <= $totalRolls; $i++) {
    $rounds[] = playRound($i);
}

// Summary stats
$scores        = array_column($rounds, 'score');
$doublesCount  = count(array_filter($rounds, fn($r) => $r['isDouble']));
$totalPoints   = array_sum($scores);
$averageScore  = round($totalPoints / count($scores), 1);
$highScore     = max($scores);
$lowScore      = min($scores);

$e = fn(string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dice Roll Game</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alfa+Slab+One&family=Work+Sans:wght@400;600&display=swap" rel="stylesheet">
    <style>
        :root {
            --felt: #12453a;
            --felt-dark: #0b2e26;
            --rail: #5a3320;
            --ivory: #f7f3e8;
            --ink: #1b1b1b;
            --brass: #e0b04a;
            --chalk: #d6e6df;
            --red: #b3342b;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: "Work Sans", system-ui, sans-serif;
            color: var(--chalk);
            background:
                radial-gradient(ellipse at 50% 0%, var(--felt) 0%, var(--felt-dark) 80%);
            border: 14px solid var(--rail);
            padding: 2rem 1rem 3rem;
        }

        main { max-width: 760px; margin: 0 auto; }

        h1 {
            font-family: "Alfa Slab One", Georgia, serif;
            font-weight: 400;
            font-size: clamp(2rem, 6vw, 3.2rem);
            color: var(--brass);
            margin: 0 0 .5rem;
            letter-spacing: .01em;
        }

        .lede { margin: 0 0 1.5rem; max-width: 52ch; }

        /* Controls */
        .controls {
            display: flex;
            flex-wrap: wrap;
            gap: .75rem;
            align-items: center;
            margin-bottom: 2rem;
        }
        .controls label { font-weight: 600; }
        select, button {
            font: inherit;
            padding: .55rem .9rem;
            border-radius: 6px;
            border: 2px solid var(--brass);
        }
        select { background: var(--felt-dark); color: var(--chalk); }
        button {
            background: var(--brass);
            color: var(--ink);
            font-weight: 600;
            cursor: pointer;
        }
        button:hover { background: #f0c564; }
        select:focus-visible, button:focus-visible {
            outline: 3px solid var(--ivory);
            outline-offset: 2px;
        }

        /* Round rows */
        .rounds { list-style: none; margin: 0; padding: 0; display: grid; gap: 1rem; }

        .round {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 1.25rem;
            align-items: center;
            padding: 1rem 1.25rem;
            border-left: 5px solid var(--chalk);
            background: rgba(0, 0, 0, .22);
            border-radius: 4px;
        }
        .round.is-double { border-left-color: var(--brass); background: rgba(224, 176, 74, .12); }

        .dice { display: flex; gap: .6rem; }

        .die {
            width: 56px;
            height: 56px;
            padding: 8px;
            display: grid;
            grid-template: repeat(3, 1fr) / repeat(3, 1fr);
            place-items: center;
            background: var(--ivory);
            border-radius: 10px;
            box-shadow: 0 3px 0 #bfb8a3, 0 6px 10px rgba(0, 0, 0, .35);
        }
        .pip {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            background: var(--ink);
        }
        /* Snake eyes / ones show red pip like casino dice */
        .die[aria-label="one"] .pip { background: var(--red); width: 14px; height: 14px; }

        .details h2 { margin: 0 0 .15rem; font-size: 1rem; color: var(--ivory); }
        .details p { margin: 0; font-size: .95rem; }
        .nickname { color: var(--brass); font-weight: 600; }
        .badge {
            display: inline-block;
            margin-top: .35rem;
            padding: .1rem .55rem;
            border-radius: 999px;
            background: var(--brass);
            color: var(--ink);
            font-size: .8rem;
            font-weight: 600;
        }

        .score {
            font-family: "Alfa Slab One", Georgia, serif;
            font-size: 2.2rem;
            color: var(--ivory);
            min-width: 2ch;
            text-align: right;
        }

        /* The one animated moment: dice tumble in, staggered by round */
        @media (prefers-reduced-motion: no-preference) {
            .die {
                animation: tumble .55s cubic-bezier(.2, .8, .3, 1) backwards;
                animation-delay: calc(var(--i) * 140ms);
            }
            @keyframes tumble {
                from { transform: translateY(-40px) rotate(-200deg); opacity: 0; }
                to   { transform: none; opacity: 1; }
            }
        }

        /* Summary */
        .summary {
            margin-top: 2.5rem;
            padding: 1.5rem;
            border: 2px solid var(--brass);
            border-radius: 6px;
        }
        .summary h2 {
            font-family: "Alfa Slab One", Georgia, serif;
            font-weight: 400;
            color: var(--brass);
            margin: 0 0 1rem;
            font-size: 1.5rem;
        }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(120px, 1fr)); gap: 1rem; margin: 0; }
        .stats div { margin: 0; }
        .stats dt { font-size: .85rem; }
        .stats dd { margin: 0; font-size: 1.8rem; font-weight: 600; color: var(--ivory); }

        @media (max-width: 520px) {
            body { border-width: 8px; }
            .round { grid-template-columns: 1fr auto; }
            .dice { grid-column: 1 / -1; }
        }
    </style>
</head>
<body>
<main>
    <h1>Let's Roll Some Dice!</h1>
    <p class="lede">Two dice, one table. Doubles are highlighted in gold, and special totals get their craps nickname.</p>

    <form class="controls" method="get">
        <label for="rolls">Number of rolls</label>
        <select id="rolls" name="rolls">
            <?php foreach ([1, 3, 5, 10, 15, 20] as $option): ?>
                <option value="<?= $option ?>" <?= $option === $totalRolls ? 'selected' : '' ?>><?= $option ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Roll the dice</button>
    </form>

    <ol class="rounds">
        <?php foreach ($rounds as $r): ?>
            <li class="round<?= $r['isDouble'] ? ' is-double' : '' ?>" style="--i: <?= $r['number'] - 1 ?>">
                <div class="dice">
                    <?= renderDie($r['dice'][0]) ?>
                    <?= renderDie($r['dice'][1]) ?>
                </div>
                <div class="details">
                    <h2>Round <?= $r['number'] ?></h2>
                    <p><?= $e($r['description']) ?></p>
                    <?php if ($r['nickname']): ?>
                        <p class="nickname"><?= $e($r['nickname']) ?></p>
                    <?php endif; ?>
                    <?php if ($r['isDouble']): ?>
                        <span class="badge">Double</span>
                    <?php endif; ?>
                </div>
                <div class="score" aria-label="Score <?= $r['score'] ?>"><?= $r['score'] ?></div>
            </li>
        <?php endforeach; ?>
    </ol>

    <section class="summary" aria-labelledby="summary-title">
        <h2 id="summary-title">
            <?= $doublesCount === 0
                ? 'No doubles this time'
                : 'Doubles on ' . $doublesCount . ' of ' . $totalRolls . ' ' . ($totalRolls === 1 ? 'roll' : 'rolls') ?>
        </h2>
        <dl class="stats">
            <div><dt>Total points</dt><dd><?= $totalPoints ?></dd></div>
            <div><dt>Average roll</dt><dd><?= $averageScore ?></dd></div>
            <div><dt>Highest</dt><dd><?= $highScore ?></dd></div>
            <div><dt>Lowest</dt><dd><?= $lowScore ?></dd></div>
        </dl>
    </section>
</main>
</body>
</html>
