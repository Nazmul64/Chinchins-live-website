<?php

namespace App\Services\MultiplayerGame;

/**
 * Server-Authoritative Carrom 2D Physics & Rules Engine.
 * Mirrors the exact 1000x1000 Carrom board coordinates so client animations
 * and server truth match 100%, while preventing client-side score/winner tampering.
 */
class CarromPhysicsService
{
    public const CR = 21.0;
    public const SR = 29.0;
    public const MAX_SPEED = 42.0;
    public const POCKETS = [[38.0, 38.0], [962.0, 38.0], [38.0, 962.0], [962.0, 962.0]];

    public function createInitialBoard(): array
    {
        $coins = [
            ['id' => 'q1', 'x' => 500.0, 'y' => 500.0, 't' => 'q'],
        ];
        $wIdx = 1;
        $bIdx = 1;

        for ($i = 0; $i < 6; $i++) {
            $a = $i * M_PI / 3.0 - M_PI / 2.0;
            $type = ($i % 2 === 1) ? 'b' : 'w';
            $coins[] = [
                'id' => $type . ($type === 'w' ? $wIdx++ : $bIdx++),
                'x'  => round(500.0 + 43.0 * cos($a), 2),
                'y'  => round(500.0 + 43.0 * sin($a), 2),
                't'  => $type,
            ];
        }

        $whiteOuter = [1, 2, 5, 6, 9, 10];
        for ($i = 0; $i < 12; $i++) {
            $a = $i * M_PI / 6.0 - M_PI / 2.0;
            $d = ($i % 2 === 1) ? 75.0 : 86.0;
            $type = in_array($i, $whiteOuter, true) ? 'w' : 'b';
            $coins[] = [
                'id' => $type . ($type === 'w' ? $wIdx++ : $bIdx++),
                'x'  => round(500.0 + $d * cos($a), 2),
                'y'  => round(500.0 + $d * sin($a), 2),
                't'  => $type,
            ];
        }

        return [
            'coins'          => $coins,
            'got'            => ['w' => 0, 'b' => 0],
            'queen_by'       => null, // 'w' | 'b' | null
            'pending_queen'  => null, // 'w' | 'b' | null
            'last_shot'      => null,
            'last_note'      => 'Match started! Place striker, pull back & shoot.',
        ];
    }

    /**
     * Simulate a player's shot on the server and return the updated board state + turn outcome.
     */
    public function simulateShot(array $board, string $shooterColor, float $strikerX, float $aimX, float $aimY, float $power, int $seatNumber): array
    {
        $me = $shooterColor === 'black' ? 'b' : 'w';
        $strikerX = max(230.0, min(770.0, $strikerX));
        $strikerY = ($seatNumber === 2 || $seatNumber === 4) ? 180.0 : 820.0;
        $power = max(0.08, min(1.0, $power));

        $len = hypot($aimX, $aimY);
        if ($len < 0.0001) {
            $aimX = 0.0;
            $aimY = $strikerY > 500 ? -1.0 : 1.0;
            $len = 1.0;
        }
        $speed = 8.0 + $power * (self::MAX_SPEED - 8.0);

        $striker = [
            'id'  => 's',
            'x'   => $strikerX,
            'y'   => $strikerY,
            'vx'  => ($aimX / $len) * $speed,
            'vy'  => ($aimY / $len) * $speed,
            'r'   => self::SR,
            'm'   => 2.4,
            't'   => 's',
            'out' => false,
        ];

        $coins = [];
        foreach ($board['coins'] as $c) {
            $coins[] = [
                'id'  => $c['id'],
                'x'   => (float) $c['x'],
                'y'   => (float) $c['y'],
                'vx'  => 0.0,
                'vy'  => 0.0,
                'r'   => self::CR,
                'm'   => 1.0,
                't'   => $c['t'],
                'out' => false,
            ];
        }

        $pocketed = [];
        $maxFrames = 320;
        $subSteps = 6;

        for ($frame = 0; $frame < $maxFrames; $frame++) {
            for ($k = 0; $k < $subSteps; $k++) {
                // Build active array references via indices: 0 = striker (if not out), 1..n = coins
                $active = [];
                if (!$striker['out']) {
                    $active[] = &$striker;
                }
                foreach ($coins as &$cRef) {
                    if (!$cRef['out']) {
                        $active[] = &$cRef;
                    }
                }
                unset($cRef);

                $count = count($active);
                for ($i = 0; $i < $count; $i++) {
                    $active[$i]['x'] += $active[$i]['vx'] / $subSteps;
                    $active[$i]['y'] += $active[$i]['vy'] / $subSteps;
                    $r = $active[$i]['r'];

                    if ($active[$i]['x'] < $r) {
                        $active[$i]['x'] = $r;
                        $active[$i]['vx'] = abs($active[$i]['vx']) * 0.75;
                    } elseif ($active[$i]['x'] > 1000.0 - $r) {
                        $active[$i]['x'] = 1000.0 - $r;
                        $active[$i]['vx'] = -abs($active[$i]['vx']) * 0.75;
                    }
                    if ($active[$i]['y'] < $r) {
                        $active[$i]['y'] = $r;
                        $active[$i]['vy'] = abs($active[$i]['vy']) * 0.75;
                    } elseif ($active[$i]['y'] > 1000.0 - $r) {
                        $active[$i]['y'] = 1000.0 - $r;
                        $active[$i]['vy'] = -abs($active[$i]['vy']) * 0.75;
                    }
                }

                // Pairwise elastic collisions
                for ($i = 0; $i < $count; $i++) {
                    for ($j = $i + 1; $j < $count; $j++) {
                        $dx = $active[$j]['x'] - $active[$i]['x'];
                        $dy = $active[$j]['y'] - $active[$i]['y'];
                        $d = hypot($dx, $dy);
                        $min = $active[$i]['r'] + $active[$j]['r'];
                        if ($d >= $min || $d <= 0.0001) {
                            continue;
                        }
                        $nx = $dx / $d;
                        $ny = $dy / $d;
                        $overlap = $min - $d;
                        $tm = $active[$i]['m'] + $active[$j]['m'];
                        $active[$i]['x'] -= $nx * $overlap * $active[$j]['m'] / $tm;
                        $active[$i]['y'] -= $ny * $overlap * $active[$j]['m'] / $tm;
                        $active[$j]['x'] += $nx * $overlap * $active[$i]['m'] / $tm;
                        $active[$j]['y'] += $ny * $overlap * $active[$i]['m'] / $tm;

                        $rv = ($active[$j]['vx'] - $active[$i]['vx']) * $nx + ($active[$j]['vy'] - $active[$i]['vy']) * $ny;
                        if ($rv < 0) {
                            $J = -1.92 * $rv / (1.0 / $active[$i]['m'] + 1.0 / $active[$j]['m']);
                            $active[$i]['vx'] -= $J * $nx / $active[$i]['m'];
                            $active[$i]['vy'] -= $J * $ny / $active[$i]['m'];
                            $active[$j]['vx'] += $J * $nx / $active[$j]['m'];
                            $active[$j]['vy'] += $J * $ny / $active[$j]['m'];
                        }
                    }
                }

                // Pocket detection
                for ($i = 0; $i < $count; $i++) {
                    if ($active[$i]['out']) continue;
                    foreach (self::POCKETS as $pk) {
                        if (hypot($active[$i]['x'] - $pk[0], $active[$i]['y'] - $pk[1]) < 40.0) {
                            $active[$i]['out'] = true;
                            $active[$i]['vx'] = 0.0;
                            $active[$i]['vy'] = 0.0;
                            $pocketed[] = $active[$i]['t'];
                            break;
                        }
                    }
                }
            }

            // Friction decay
            $moving = false;
            if (!$striker['out']) {
                $v = hypot($striker['vx'], $striker['vy']);
                $n = max(0.0, $v * 0.988 - 0.07);
                if ($v > 0) {
                    $striker['vx'] *= $n / $v;
                    $striker['vy'] *= $n / $v;
                }
                if ($n > 0) $moving = true;
            }
            foreach ($coins as &$cRef) {
                if ($cRef['out']) continue;
                $v = hypot($cRef['vx'], $cRef['vy']);
                $n = max(0.0, $v * 0.988 - 0.07);
                if ($v > 0) {
                    $cRef['vx'] *= $n / $v;
                    $cRef['vy'] *= $n / $v;
                }
                if ($n > 0) $moving = true;
            }
            unset($cRef);

            if (!$moving) {
                break;
            }
        }

        // Remaining coins on board
        $remaining = [];
        foreach ($coins as $c) {
            if (!$c['out']) {
                $remaining[] = ['id' => $c['id'], 'x' => round($c['x'], 2), 'y' => round($c['y'], 2), 't' => $c['t']];
            }
        }

        // Apply Carrom rules
        $got = $board['got'] ?? ['w' => 0, 'b' => 0];
        $queenBy = $board['queen_by'] ?? null;
        $pending = $board['pending_queen'] ?? null;

        $foul = in_array('s', $pocketed, true);
        $ownPocketed = count(array_filter($pocketed, fn($t) => $t === $me));
        foreach ($pocketed as $t) {
            if ($t === 'w' || $t === 'b') {
                $got[$t] = ($got[$t] ?? 0) + 1;
            }
        }

        $note = '';
        $keepTurn = false;
        $pocketedQueen = in_array('q', $pocketed, true);

        if ($pocketedQueen || $pending === $me) {
            if ($ownPocketed > 0 && !$foul) {
                $queenBy = $me;
                $pending = null;
                $note .= 'Queen covered! (+3 pts) ';
            } elseif ($pocketedQueen && !$foul) {
                $pending = $me;
                $keepTurn = true;
                $note .= 'Pocket one of your coins to cover the Queen. ';
            } else {
                $pending = null;
                $this->respawnCoin($remaining, 'q');
                $note .= 'Queen returned to center. ';
            }
        }

        if ($foul) {
            $note .= 'Foul: striker pocketed. ';
            if (($got[$me] ?? 0) > 0) {
                $got[$me]--;
                $this->respawnCoin($remaining, $me);
            }
        } elseif ($ownPocketed > 0) {
            $keepTurn = true;
        }

        // Queen must be covered before last coin
        foreach (['w', 'b'] as $side) {
            if (($got[$side] ?? 0) >= 9 && $queenBy === null && $pending === null) {
                $got[$side]--;
                $this->respawnCoin($remaining, $side);
                $keepTurn = false;
                $note .= 'Queen must be covered before final coin. ';
            }
        }

        $winnerSide = null;
        if (($got['w'] ?? 0) >= 9 && $pending === null) {
            $winnerSide = 'white';
        } elseif (($got['b'] ?? 0) >= 9 && $pending === null) {
            $winnerSide = 'black';
        }

        $whiteScore = (int) ($got['w'] ?? 0) + ($queenBy === 'w' ? 3 : 0);
        $blackScore = (int) ($got['b'] ?? 0) + ($queenBy === 'b' ? 3 : 0);

        $newBoard = [
            'coins'         => $remaining,
            'got'           => $got,
            'queen_by'      => $queenBy,
            'pending_queen' => $pending,
            'last_shot'     => [
                'striker_x' => round($strikerX, 2),
                'striker_y' => $strikerY,
                'aim_x'     => round($aimX / $len, 4),
                'aim_y'     => round($aimY / $len, 4),
                'power'     => round($power, 3),
                'pocketed'  => $pocketed,
                'foul'      => $foul,
            ],
            'last_note'     => trim($note) ?: ($ownPocketed > 0 ? 'Great shot! Bonus turn!' : 'Turn passed.'),
        ];

        return [
            'board_state' => $newBoard,
            'pocketed'    => $pocketed,
            'foul'        => $foul,
            'keep_turn'   => $keepTurn && !$foul && $winnerSide === null,
            'winner_side' => $winnerSide,
            'scores'      => ['white' => $whiteScore, 'black' => $blackScore],
            'note'        => $newBoard['last_note'],
        ];
    }

    protected function respawnCoin(array &$coins, string $type): void
    {
        for ($i = 0; $i < 300; $i++) {
            $d = $i * 0.7;
            $a = $i * 2.4;
            $x = 500.0 + $d * cos($a);
            $y = 500.0 + $d * sin($a);
            $free = true;
            foreach ($coins as $c) {
                if (hypot($c['x'] - $x, $c['y'] - $y) < self::CR * 2.05) {
                    $free = false;
                    break;
                }
            }
            if ($free) {
                $coins[] = ['id' => $type . '_r' . mt_rand(10, 999), 'x' => round($x, 2), 'y' => round($y, 2), 't' => $type];
                return;
            }
        }
    }
}
