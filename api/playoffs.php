<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$userId = requireAuthUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

/**
 * Compute Top 1 and Top 2 qualifiers per bracket using Head-to-Head (Winner Over the Other) tiebreaker.
 */
function getBracketQualifiers($pdo, $userId, $category = 'mens_doubles') {
    $stmt = $pdo->prepare("
        SELECT 
            t.id as team_id,
            CONCAT(t.player1, ' / ', t.player2) as team_name,
            t.bracket_id,
            b.name as bracket_name,
            COUNT(CASE WHEN m.status = 'completed' THEN 1 END) as games_played,
            COUNT(CASE WHEN m.status = 'completed' AND (
                (m.team1_id = t.id AND m.team1_score > m.team2_score) OR
                (m.team2_id = t.id AND m.team2_score > m.team1_score)
            ) THEN 1 END) as wins,
            COUNT(CASE WHEN m.status = 'completed' AND (
                (m.team1_id = t.id AND m.team1_score < m.team2_score) OR
                (m.team2_id = t.id AND m.team2_score < m.team1_score)
            ) THEN 1 END) as losses,
            COALESCE(SUM(CASE 
                WHEN m.status = 'completed' AND m.team1_id = t.id THEN m.team1_score
                WHEN m.status = 'completed' AND m.team2_id = t.id THEN m.team2_score
                ELSE 0 
            END), 0) as points_for,
            COALESCE(SUM(CASE 
                WHEN m.status = 'completed' AND m.team1_id = t.id THEN m.team2_score
                WHEN m.status = 'completed' AND m.team2_id = t.id THEN m.team1_score
                ELSE 0 
            END), 0) as points_against,
            (
                COALESCE(SUM(CASE 
                    WHEN m.status = 'completed' AND m.team1_id = t.id THEN m.team1_score
                    WHEN m.status = 'completed' AND m.team2_id = t.id THEN m.team2_score
                    ELSE 0 
                END), 0) -
                COALESCE(SUM(CASE 
                    WHEN m.status = 'completed' AND m.team1_id = t.id THEN m.team2_score
                    WHEN m.status = 'completed' AND m.team2_id = t.id THEN m.team1_score
                    ELSE 0 
                END), 0)
            ) as point_diff
        FROM teams t
        JOIN brackets b ON t.bracket_id = b.id
        LEFT JOIN matches m ON (m.team1_id = t.id OR m.team2_id = t.id)
        WHERE t.user_id = ? AND t.category = ? AND t.is_checked_in = 1 AND t.is_checked_out = 0
        GROUP BY t.id, t.player1, t.player2, t.bracket_id, b.name
        ORDER BY b.name, wins DESC, losses ASC, point_diff DESC, points_for DESC, games_played ASC, t.id ASC
    ");
    $stmt->execute([$userId, $category]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $mStmt = $pdo->prepare("SELECT bracket_id, team1_id, team2_id, team1_score, team2_score FROM matches WHERE user_id = ? AND status = 'completed' AND category = ?");
    $mStmt->execute([$userId, $category]);
    $mRows = $mStmt->fetchAll(PDO::FETCH_ASSOC);
    $matchesByBracket = [];
    foreach ($mRows as $cm) {
        $matchesByBracket[(int)$cm['bracket_id']][] = $cm;
    }

    $byBracket = [];
    foreach ($rows as $r) {
        $r['team_id'] = (int)$r['team_id'];
        $r['bracket_id'] = (int)$r['bracket_id'];
        $r['wins'] = (int)$r['wins'];
        $r['losses'] = (int)$r['losses'];
        $r['games_played'] = (int)$r['games_played'];
        $r['points_for'] = (int)$r['points_for'];
        $r['points_against'] = (int)$r['points_against'];
        $r['point_diff'] = $r['points_for'] - $r['points_against'];
        $byBracket[$r['bracket_name']][] = $r;
    }

    $qualifiers = [];
    $bNames = $pdo->query("SELECT name FROM brackets ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
    foreach ($bNames as $bn) {
        $qualifiers[$bn] = [];
    }
    foreach ($byBracket as $bName => $bTeams) {
        $bId = $bTeams[0]['bracket_id'];
        $bMatches = $matchesByBracket[$bId] ?? [];

        $getDirectH2H = function($idA, $idB) use ($bMatches) {
            $aWins = 0; $bWins = 0; $played = 0;
            foreach ($bMatches as $m) {
                if ($m['team1_id'] == $idA && $m['team2_id'] == $idB) {
                    $played++;
                    if ($m['team1_score'] > $m['team2_score']) $aWins++;
                    elseif ($m['team2_score'] > $m['team1_score']) $bWins++;
                } elseif ($m['team1_id'] == $idB && $m['team2_id'] == $idA) {
                    $played++;
                    if ($m['team2_score'] > $m['team1_score']) $aWins++;
                    elseif ($m['team1_score'] > $m['team2_score']) $bWins++;
                }
            }
            return ['played' => $played, 'a_wins' => $aWins, 'b_wins' => $bWins];
        };

        $wlGroups = [];
        foreach ($bTeams as $t) {
            $wlGroups[$t['wins'] . '-' . $t['losses']][] = $t;
        }
        uksort($wlGroups, function($k1, $k2) {
            [$w1, $l1] = array_map('intval', explode('-', $k1));
            [$w2, $l2] = array_map('intval', explode('-', $k2));
            if ($w1 !== $w2) return $w2 <=> $w1;
            return $l1 <=> $l2;
        });

        $sorted = [];
        foreach ($wlGroups as $group) {
            if (count($group) > 1 && ($group[0]['wins'] > 0 || $group[0]['losses'] > 0)) {
                $tiedIds = array_column($group, 'team_id');
                $h2hStats = [];
                foreach ($tiedIds as $tid) $h2hStats[$tid] = ['wins' => 0, 'pf' => 0, 'pa' => 0, 'diff' => 0];
                foreach ($bMatches as $m) {
                    $t1 = (int)$m['team1_id']; $t2 = (int)$m['team2_id'];
                    if (in_array($t1, $tiedIds, true) && in_array($t2, $tiedIds, true)) {
                        $s1 = (int)$m['team1_score']; $s2 = (int)$m['team2_score'];
                        $h2hStats[$t1]['pf'] += $s1; $h2hStats[$t1]['pa'] += $s2;
                        $h2hStats[$t2]['pf'] += $s2; $h2hStats[$t2]['pa'] += $s1;
                        if ($s1 > $s2) $h2hStats[$t1]['wins']++;
                        elseif ($s2 > $s1) $h2hStats[$t2]['wins']++;
                    }
                }
                foreach ($tiedIds as $tid) $h2hStats[$tid]['diff'] = $h2hStats[$tid]['pf'] - $h2hStats[$tid]['pa'];

                usort($group, function($a, $b) use ($h2hStats, $getDirectH2H) {
                    $sa = $h2hStats[$a['team_id']]; $sb = $h2hStats[$b['team_id']];
                    if ($sa['wins'] !== $sb['wins']) return $sb['wins'] <=> $sa['wins'];
                    $direct = $getDirectH2H($a['team_id'], $b['team_id']);
                    if ($direct['played'] > 0 && $direct['a_wins'] !== $direct['b_wins']) return $direct['b_wins'] <=> $direct['a_wins'];
                    if ($sa['diff'] !== $sb['diff']) return $sb['diff'] <=> $sa['diff'];
                    if ($a['point_diff'] !== $b['point_diff']) return $b['point_diff'] <=> $a['point_diff'];
                    if ($a['points_for'] !== $b['points_for']) return $b['points_for'] <=> $a['points_for'];
                    return $a['games_played'] <=> $b['games_played'];
                });
            }
            foreach ($group as $gt) $sorted[] = $gt;
        }

        $qualifiers[$bName] = $sorted;
    }

    return $qualifiers;
}

switch ($method) {
    case 'GET':
        $category = $_GET['category'] ?? 'mens_doubles';
        $qualifiers = getBracketQualifiers($pdo, $userId, $category);

        $stmt = $pdo->prepare("
            SELECT p.*,
                CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                CONCAT(t2.player1, ' / ', t2.player2) AS team2_name,
                CONCAT(tw.player1, ' / ', tw.player2) AS winner_name,
                c.name AS court_name
            FROM playoffs p
            LEFT JOIN teams t1 ON p.team1_id = t1.id
            LEFT JOIN teams t2 ON p.team2_id = t2.id
            LEFT JOIN teams tw ON p.winner_team_id = tw.id
            LEFT JOIN courts c ON p.court_id = c.id
            WHERE p.user_id = ? AND p.category = ?
            ORDER BY FIELD(p.round, 'round_of_16', 'quarterfinals', 'semifinals', 'finals', 'third_place'), p.match_number ASC
        ");
        $stmt->execute([$userId, $category]);
        $matches = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $champion = null;
        $silver   = null;
        $bronze   = null;
        foreach ($matches as $m) {
            if ($m['round'] === 'finals' && $m['status'] === 'completed' && !empty($m['winner_team_id'])) {
                $champion = [
                    'team_id'   => (int)$m['winner_team_id'],
                    'team_name' => $m['winner_name']
                ];
                $isT1Winner = ((int)$m['winner_team_id'] === (int)$m['team1_id']);
                $silver = [
                    'team_id'   => $isT1Winner ? (int)$m['team2_id'] : (int)$m['team1_id'],
                    'team_name' => $isT1Winner ? $m['team2_name'] : $m['team1_name']
                ];
            }
            if ($m['round'] === 'third_place' && $m['status'] === 'completed' && !empty($m['winner_team_id'])) {
                $bronze = [
                    'team_id'   => (int)$m['winner_team_id'],
                    'team_name' => $m['winner_name']
                ];
            }
        }

        // Flat list of strictly Top 1 & Top 2 qualifiers with seed labels
        // If playoffs already exist, ensure all seeded teams from the opening round are included with their exact seeds
        $allQualifiers = [];
        $seenTeamIds = [];
        $openingRound = null;
        foreach (['round_of_16', 'quarterfinals', 'semifinals', 'finals'] as $rCheck) {
            foreach ($matches as $m) {
                if ($m['round'] === $rCheck) { $openingRound = $rCheck; break 2; }
            }
        }

        if ($openingRound) {
            foreach ($matches as $m) {
                if ($m['round'] !== $openingRound) continue;
                if (!empty($m['team1_id']) && !isset($seenTeamIds[(int)$m['team1_id']])) {
                    $seenTeamIds[(int)$m['team1_id']] = true;
                    $allQualifiers[] = [
                        'team_id'   => (int)$m['team1_id'],
                        'team_name' => $m['team1_name'],
                        'seed'      => $m['team1_seed'] ?: 'Q'
                    ];
                }
                if (!empty($m['team2_id']) && !isset($seenTeamIds[(int)$m['team2_id']])) {
                    $seenTeamIds[(int)$m['team2_id']] = true;
                    $allQualifiers[] = [
                        'team_id'   => (int)$m['team2_id'],
                        'team_name' => $m['team2_name'],
                        'seed'      => $m['team2_seed'] ?: 'Q'
                    ];
                }
            }
        } else {
            foreach (array_keys($qualifiers) as $bName) {
                if (!empty($qualifiers[$bName])) {
                    foreach ($qualifiers[$bName] as $idx => $qt) {
                        $qt['seed'] = $bName . ($idx + 1);
                        $allQualifiers[] = $qt;
                    }
                }
            }
        }

        echo json_encode([
            'qualifiers'     => $qualifiers,
            'all_qualifiers' => $allQualifiers,
            'matches'        => $matches,
            'champion'       => $champion,
            'podium'         => [
                'gold'   => $champion,
                'silver' => $silver,
                'bronze' => $bronze
            ]
        ]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);

        if ($action === 'generate') {
            $category = !empty($data['category']) ? $data['category'] : 'mens_doubles';
            $bracketCounts = is_array($data['bracket_counts'] ?? null) ? $data['bracket_counts'] : [];
            $q = getBracketQualifiers($pdo, $userId, $category);

            // Collect active brackets & selected number of qualifiers per bracket
            $activeBrackets = [];
            $selectedByBracket = [];
            $allQualifiers = [];
            foreach (array_keys($q) as $bName) {
                $take = isset($bracketCounts[$bName]) ? max(0, (int)$bracketCounts[$bName]) : 2;
                if ($take === 0 || empty($q[$bName])) continue;

                $slice = array_slice($q[$bName], 0, $take);
                if (!empty($slice)) {
                    $activeBrackets[] = $bName;
                    $selectedByBracket[$bName] = [];
                    foreach ($slice as $idx => $qt) {
                        $qt['seed'] = $bName . ($idx + 1);
                        $selectedByBracket[$bName][] = $qt;
                        $allQualifiers[] = $qt;
                    }
                }
            }

            $totalQualified = count($allQualifiers);
            if ($totalQualified < 2) {
                http_response_code(400);
                echo json_encode(['error' => 'Please select at least 2 teams across your brackets to generate playoffs.']);
                break;
            }

            // Clear existing playoff bracket for this user & category only
            $pdo->prepare("DELETE FROM playoffs WHERE user_id = ? AND category = ?")->execute([$userId, $category]);
            $ins = $pdo->prepare("INSERT INTO playoffs (user_id, round, match_number, team1_id, team2_id, team1_seed, team2_seed, category) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

            if ($totalQualified === 2) {
                $t1 = $allQualifiers[0];
                $t2 = $allQualifiers[1];
                $ins->execute([$userId, 'finals', 1, $t1['team_id'], $t2['team_id'], $t1['seed'], $t2['seed'], $category]);
                echo json_encode(['message' => 'Direct to Finals generated (2 qualifiers)!']);
                break;
            }

            if ($totalQualified <= 4) {
                $sf1T1 = null; $sf1T2 = null; $sf1S1 = 'SF1-A'; $sf1S2 = 'SF1-B';
                $sf2T1 = null; $sf2T2 = null; $sf2S1 = 'SF2-A'; $sf2S2 = 'SF2-B';

                if (count($activeBrackets) === 2 && count($selectedByBracket[$activeBrackets[0]]) >= 2 && count($selectedByBracket[$activeBrackets[1]]) >= 2) {
                    $b1 = $activeBrackets[0];
                    $b2 = $activeBrackets[1];
                    $sf1T1 = $selectedByBracket[$b1][0]['team_id'] ?? null;
                    $sf1T2 = $selectedByBracket[$b2][1]['team_id'] ?? null;
                    $sf1S1 = $b1 . '1';
                    $sf1S2 = $b2 . '2';

                    $sf2T1 = $selectedByBracket[$b2][0]['team_id'] ?? null;
                    $sf2T2 = $selectedByBracket[$b1][1]['team_id'] ?? null;
                    $sf2S1 = $b2 . '1';
                    $sf2S2 = $b1 . '2';
                } else {
                    $sf1T1 = $allQualifiers[0]['team_id'] ?? null;
                    $sf1T2 = $allQualifiers[3]['team_id'] ?? null;
                    $sf1S1 = $allQualifiers[0]['seed'] ?? 'S1';
                    $sf1S2 = $allQualifiers[3]['seed'] ?? 'BYE';

                    $sf2T1 = $allQualifiers[1]['team_id'] ?? null;
                    $sf2T2 = $allQualifiers[2]['team_id'] ?? null;
                    $sf2S1 = $allQualifiers[1]['seed'] ?? 'S2';
                    $sf2S2 = $allQualifiers[2]['seed'] ?? 'S3';
                }

                $ins->execute([$userId, 'semifinals', 1, $sf1T1, $sf1T2, $sf1S1, $sf1S2, $category]);
                $ins->execute([$userId, 'semifinals', 2, $sf2T1, $sf2T2, $sf2S1, $sf2S2, $category]);
                $ins->execute([$userId, 'finals', 1, null, null, 'W-SF1', 'W-SF2', $category]);
                $ins->execute([$userId, 'third_place', 1, null, null, 'L-SF1', 'L-SF2', $category]);

                echo json_encode(['message' => "Direct to Semifinals generated ($totalQualified qualifiers)! You can manually change matchups anytime."]);
                break;
            }

            $seedItem = function($bracket, $index) use ($selectedByBracket) {
                return $selectedByBracket[$bracket][$index] ?? null;
            };

            // 9 to 16 qualifiers -> Round of 16 -> Quarterfinals -> Semifinals -> Finals & 3rd Place
            if ($totalQualified > 8) {
                if (count($activeBrackets) === 8 && max(array_map('count', $selectedByBracket)) <= 2) {
                    // 8-Bracket Mirror Crossover: A vs H, B vs G, C vs F, D vs E (same-bracket #1 & #2 on opposite halves)
                    [$b1, $b2, $b3, $b4, $b5, $b6, $b7, $b8] = $activeBrackets;
                    $r16Pairs = [
                        // Top Half -> QF1 & QF2 -> SF1
                        [1, $seedItem($b1, 0)['team_id'] ?? null, $seedItem($b8, 1)['team_id'] ?? null, "{$b1}1", isset($selectedByBracket[$b8][1]) ? "{$b8}2" : 'BYE'],
                        [2, $seedItem($b4, 0)['team_id'] ?? null, $seedItem($b5, 1)['team_id'] ?? null, "{$b4}1", isset($selectedByBracket[$b5][1]) ? "{$b5}2" : 'BYE'],
                        [3, $seedItem($b2, 0)['team_id'] ?? null, $seedItem($b7, 1)['team_id'] ?? null, "{$b2}1", isset($selectedByBracket[$b7][1]) ? "{$b7}2" : 'BYE'],
                        [4, $seedItem($b3, 0)['team_id'] ?? null, $seedItem($b6, 1)['team_id'] ?? null, "{$b3}1", isset($selectedByBracket[$b6][1]) ? "{$b6}2" : 'BYE'],
                        // Bottom Half -> QF3 & QF4 -> SF2
                        [5, $seedItem($b5, 0)['team_id'] ?? null, $seedItem($b4, 1)['team_id'] ?? null, "{$b5}1", isset($selectedByBracket[$b4][1]) ? "{$b4}2" : 'BYE'],
                        [6, $seedItem($b8, 0)['team_id'] ?? null, $seedItem($b1, 1)['team_id'] ?? null, "{$b8}1", isset($selectedByBracket[$b1][1]) ? "{$b1}2" : 'BYE'],
                        [7, $seedItem($b6, 0)['team_id'] ?? null, $seedItem($b3, 1)['team_id'] ?? null, "{$b6}1", isset($selectedByBracket[$b3][1]) ? "{$b3}2" : 'BYE'],
                        [8, $seedItem($b7, 0)['team_id'] ?? null, $seedItem($b2, 1)['team_id'] ?? null, "{$b7}1", isset($selectedByBracket[$b2][1]) ? "{$b2}2" : 'BYE'],
                    ];
                } elseif (count($activeBrackets) === 4 && max(array_map('count', $selectedByBracket)) <= 4) {
                    // 4-Bracket Top-4 Crossover: A vs D and B vs C
                    [$b1, $b2, $b3, $b4] = $activeBrackets;
                    $sOrBye = fn($br, $idx) => isset($selectedByBracket[$br][$idx]) ? "{$br}" . ($idx + 1) : 'BYE';
                    $r16Pairs = [
                        [1, $seedItem($b1, 0)['team_id'] ?? null, $seedItem($b4, 3)['team_id'] ?? null, "{$b1}1", $sOrBye($b4, 3)],
                        [2, $seedItem($b2, 1)['team_id'] ?? null, $seedItem($b3, 2)['team_id'] ?? null, $sOrBye($b2, 1), $sOrBye($b3, 2)],
                        [3, $seedItem($b2, 0)['team_id'] ?? null, $seedItem($b3, 3)['team_id'] ?? null, "{$b2}1", $sOrBye($b3, 3)],
                        [4, $seedItem($b1, 1)['team_id'] ?? null, $seedItem($b4, 2)['team_id'] ?? null, $sOrBye($b1, 1), $sOrBye($b4, 2)],
                        [5, $seedItem($b3, 0)['team_id'] ?? null, $seedItem($b2, 3)['team_id'] ?? null, "{$b3}1", $sOrBye($b2, 3)],
                        [6, $seedItem($b4, 1)['team_id'] ?? null, $seedItem($b1, 2)['team_id'] ?? null, $sOrBye($b4, 1), $sOrBye($b1, 2)],
                        [7, $seedItem($b4, 0)['team_id'] ?? null, $seedItem($b1, 3)['team_id'] ?? null, "{$b4}1", $sOrBye($b1, 3)],
                        [8, $seedItem($b3, 1)['team_id'] ?? null, $seedItem($b2, 2)['team_id'] ?? null, $sOrBye($b3, 1), $sOrBye($b2, 2)],
                    ];
                } else {
                    // General tiered 16-slot seeding across active brackets
                    $tiered = [];
                    $maxLen = max(array_map('count', $selectedByBracket));
                    for ($rank = 0; $rank < $maxLen; $rank++) {
                        foreach ($activeBrackets as $bName) {
                            if (isset($selectedByBracket[$bName][$rank])) {
                                $tiered[] = $selectedByBracket[$bName][$rank];
                            }
                        }
                    }
                    $slots = array_pad(array_slice($tiered, 0, 16), 16, null);
                    $mk16 = fn($idx, $fb) => [$slots[$idx]['team_id'] ?? null, $slots[$idx]['seed'] ?? $fb];
                    [$t1,$s1]   = $mk16(0,'S1');  [$t16,$s16] = $mk16(15,'BYE');
                    [$t8,$s8]   = $mk16(7,'S8');  [$t9,$s9]   = $mk16(8,'BYE');
                    [$t4,$s4]   = $mk16(3,'S4');  [$t13,$s13] = $mk16(12,'BYE');
                    [$t5,$s5]   = $mk16(4,'S5');  [$t12,$s12] = $mk16(11,'BYE');
                    [$t2,$s2]   = $mk16(1,'S2');  [$t15,$s15] = $mk16(14,'BYE');
                    [$t7,$s7]   = $mk16(6,'S7');  [$t10,$s10] = $mk16(9,'BYE');
                    [$t3,$s3]   = $mk16(2,'S3');  [$t14,$s14] = $mk16(13,'BYE');
                    [$t6,$s6]   = $mk16(5,'S6');  [$t11,$s11] = $mk16(10,'BYE');
                    $r16Pairs = [
                        [1, $t1, $t16, $s1, $s16],
                        [2, $t8, $t9,  $s8, $s9],
                        [3, $t4, $t13, $s4, $s13],
                        [4, $t5, $t12, $s5, $s12],
                        [5, $t2, $t15, $s2, $s15],
                        [6, $t7, $t10, $s7, $s10],
                        [7, $t3, $t14, $s3, $s14],
                        [8, $t6, $t11, $s6, $s11],
                    ];
                }

                $qfAuto = [1 => [null, null], 2 => [null, null], 3 => [null, null], 4 => [null, null]];
                $insR16Bye = $pdo->prepare("INSERT INTO playoffs (user_id, round, match_number, team1_id, team2_id, team1_seed, team2_seed, winner_team_id, status, category) VALUES (?, 'round_of_16', ?, ?, ?, ?, ?, ?, 'completed', ?)");

                foreach ($r16Pairs as $p) {
                    [$mNum, $pT1, $pT2, $pS1, $pS2] = $p;
                    if (($pT1 && !$pT2 && $pS2 === 'BYE') || (!$pT1 && $pT2 && $pS1 === 'BYE')) {
                        $byeWinner = $pT1 ?: $pT2;
                        $insR16Bye->execute([$userId, $mNum, $pT1, $pT2, $pS1, $pS2, $byeWinner, $category]);
                        $targetQf = (int)ceil($mNum / 2);
                        $slotIdx  = ($mNum % 2 === 1) ? 0 : 1;
                        $qfAuto[$targetQf][$slotIdx] = $byeWinner;
                    } else {
                        $ins->execute([$userId, 'round_of_16', $mNum, $pT1, $pT2, $pS1, $pS2, $category]);
                    }
                }

                $ins->execute([$userId, 'quarterfinals', 1, $qfAuto[1][0], $qfAuto[1][1], 'W-R16-1', 'W-R16-2', $category]);
                $ins->execute([$userId, 'quarterfinals', 2, $qfAuto[2][0], $qfAuto[2][1], 'W-R16-3', 'W-R16-4', $category]);
                $ins->execute([$userId, 'quarterfinals', 3, $qfAuto[3][0], $qfAuto[3][1], 'W-R16-5', 'W-R16-6', $category]);
                $ins->execute([$userId, 'quarterfinals', 4, $qfAuto[4][0], $qfAuto[4][1], 'W-R16-7', 'W-R16-8', $category]);
                $ins->execute([$userId, 'semifinals', 1, null, null, 'W-QF1', 'W-QF2', $category]);
                $ins->execute([$userId, 'semifinals', 2, null, null, 'W-QF3', 'W-QF4', $category]);
                $ins->execute([$userId, 'finals', 1, null, null, 'W-SF1', 'W-SF2', $category]);
                $ins->execute([$userId, 'third_place', 1, null, null, 'L-SF1', 'L-SF2', $category]);

                echo json_encode(['message' => "Round of 16 elimination bracket generated ($totalQualified qualifiers with crossover seeding)!"]);
                break;
            }

            if (count($activeBrackets) === 8 && max(array_map('count', $selectedByBracket)) === 1) {
                // 8 brackets x Top 1 (8 qualifiers) -> Crossover Quarterfinals: A1 vs H1, D1 vs E1, B1 vs G1, C1 vs F1
                [$b1, $b2, $b3, $b4, $b5, $b6, $b7, $b8] = $activeBrackets;
                $qfPairs = [
                    [1, $seedItem($b1, 0)['team_id'] ?? null, $seedItem($b8, 0)['team_id'] ?? null, "{$b1}1", "{$b8}1"],
                    [2, $seedItem($b4, 0)['team_id'] ?? null, $seedItem($b5, 0)['team_id'] ?? null, "{$b4}1", "{$b5}1"],
                    [3, $seedItem($b2, 0)['team_id'] ?? null, $seedItem($b7, 0)['team_id'] ?? null, "{$b2}1", "{$b7}1"],
                    [4, $seedItem($b3, 0)['team_id'] ?? null, $seedItem($b6, 0)['team_id'] ?? null, "{$b3}1", "{$b6}1"],
                ];
            } elseif (count($activeBrackets) === 2 && count($selectedByBracket[$activeBrackets[0]]) === 4 && count($selectedByBracket[$activeBrackets[1]]) === 4) {
                $b1 = $activeBrackets[0];
                $b2 = $activeBrackets[1];
                $qfPairs = [
                    [1, $seedItem($b1, 0)['team_id'], $seedItem($b2, 3)['team_id'], "{$b1}1", "{$b2}4"],
                    [2, $seedItem($b2, 1)['team_id'], $seedItem($b1, 2)['team_id'], "{$b2}2", "{$b1}3"],
                    [3, $seedItem($b2, 0)['team_id'], $seedItem($b1, 3)['team_id'], "{$b2}1", "{$b1}4"],
                    [4, $seedItem($b1, 1)['team_id'], $seedItem($b2, 2)['team_id'], "{$b1}2", "{$b2}3"],
                ];
            } elseif (count($activeBrackets) === 4 && max(array_map('count', $selectedByBracket)) <= 2) {
                // Crossover Quarterfinals: A vs D and B vs C (opposite halves so same-bracket teams only meet in Finals)
                [$b1, $b2, $b3, $b4] = $activeBrackets;
                $qfPairs = [
                    [1, $seedItem($b1, 0)['team_id'] ?? null, $seedItem($b4, 1)['team_id'] ?? null, "{$b1}1", isset($selectedByBracket[$b4][1]) ? "{$b4}2" : 'BYE'],
                    [2, $seedItem($b2, 0)['team_id'] ?? null, $seedItem($b3, 1)['team_id'] ?? null, "{$b2}1", isset($selectedByBracket[$b3][1]) ? "{$b3}2" : 'BYE'],
                    [3, $seedItem($b3, 0)['team_id'] ?? null, $seedItem($b2, 1)['team_id'] ?? null, "{$b3}1", isset($selectedByBracket[$b2][1]) ? "{$b2}2" : 'BYE'],
                    [4, $seedItem($b4, 0)['team_id'] ?? null, $seedItem($b1, 1)['team_id'] ?? null, "{$b4}1", isset($selectedByBracket[$b1][1]) ? "{$b1}2" : 'BYE'],
                ];
            } else {
                // Tiered seeding across active brackets: all #1s, then #2s, #3s, etc.
                $tiered = [];
                $maxLen = max(array_map('count', $selectedByBracket));
                for ($rank = 0; $rank < $maxLen; $rank++) {
                    foreach ($activeBrackets as $bName) {
                        if (isset($selectedByBracket[$bName][$rank])) {
                            $tiered[] = $selectedByBracket[$bName][$rank];
                        }
                    }
                }
                $slots = array_pad(array_slice($tiered, 0, 8), 8, null);
                $mk = function($idx, $fallback) use ($slots) {
                    return [
                        $slots[$idx]['team_id'] ?? null,
                        $slots[$idx]['seed'] ?? $fallback
                    ];
                };
                [$t1, $s1] = $mk(0, 'S1'); [$t8, $s8] = $mk(7, 'BYE');
                [$t4, $s4] = $mk(3, 'S4'); [$t5, $s5] = $mk(4, 'BYE');
                [$t2, $s2] = $mk(1, 'S2'); [$t7, $s7] = $mk(6, 'BYE');
                [$t3, $s3] = $mk(2, 'S3'); [$t6, $s6] = $mk(5, 'BYE');
                $qfPairs = [
                    [1, $t1, $t8, $s1, $s8],
                    [2, $t4, $t5, $s4, $s5],
                    [3, $t2, $t7, $s2, $s7],
                    [4, $t3, $t6, $s3, $s6],
                ];
            }

            foreach ($qfPairs as $p) {
                $ins->execute([$userId, 'quarterfinals', $p[0], $p[1], $p[2], $p[3], $p[4], $category]);
            }

            $ins->execute([$userId, 'semifinals', 1, null, null, 'W-QF1', 'W-QF2', $category]);
            $ins->execute([$userId, 'semifinals', 2, null, null, 'W-QF3', 'W-QF4', $category]);
            $ins->execute([$userId, 'finals', 1, null, null, 'W-SF1', 'W-SF2', $category]);
            $ins->execute([$userId, 'third_place', 1, null, null, 'L-SF1', 'L-SF2', $category]);

            echo json_encode(['message' => "Quarterfinals & Finals bracket generated ($totalQualified qualifiers)! You can manually adjust any matchup."]);
            break;
        }

        if ($action === 'set_teams') {
            $playoffId = $data['playoff_id'] ?? null;
            $team1Id = !empty($data['team1_id']) ? (int)$data['team1_id'] : null;
            $team2Id = !empty($data['team2_id']) ? (int)$data['team2_id'] : null;

            if (!$playoffId) {
                http_response_code(400);
                echo json_encode(['error' => 'playoff_id is required.']);
                break;
            }
            if ($team1Id && $team2Id && $team1Id === $team2Id) {
                http_response_code(400);
                echo json_encode(['error' => 'A team cannot play against itself. Please select two different teams.']);
                break;
            }

            $pdo->prepare("UPDATE playoffs SET team1_id = ?, team2_id = ? WHERE id = ?")
                ->execute([$team1Id, $team2Id, $playoffId]);

            echo json_encode(['message' => 'Matchup updated!']);
            break;
        }

        if ($action === 'score') {
            $playoffId = $data['playoff_id'] ?? null;
            $score1 = $data['team1_score'] ?? null;
            $score2 = $data['team2_score'] ?? null;
            $courtId = !empty($data['court_id']) ? (int)$data['court_id'] : null;

            if (!$playoffId || $score1 === null || $score2 === null) {
                http_response_code(400);
                echo json_encode(['error' => 'Match ID and both scores are required.']);
                break;
            }
            if ((int)$score1 === (int)$score2) {
                http_response_code(400);
                echo json_encode(['error' => 'Playoff matches cannot end in a draw. Please enter a winning score.']);
                break;
            }

            $stmt = $pdo->prepare("SELECT * FROM playoffs WHERE id = ?");
            $stmt->execute([$playoffId]);
            $match = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$match) {
                http_response_code(404);
                echo json_encode(['error' => 'Playoff match not found.']);
                break;
            }
            if (empty($match['team1_id']) || empty($match['team2_id'])) {
                http_response_code(400);
                echo json_encode(['error' => 'Both teams must be determined before recording a score.']);
                break;
            }

            $winnerId = ((int)$score1 > (int)$score2) ? $match['team1_id'] : $match['team2_id'];
            $loserId  = ((int)$score1 > (int)$score2) ? $match['team2_id'] : $match['team1_id'];

            $pdo->prepare("
                UPDATE playoffs
                SET team1_score = ?, team2_score = ?, winner_team_id = ?, court_id = ?, status = 'completed', played_at = NOW()
                WHERE id = ?
            ")->execute([(int)$score1, (int)$score2, $winnerId, $courtId, $playoffId]);

            // Free any court running this playoff match
            $pdo->prepare("UPDATE courts SET current_playoff_id = NULL, status = 'available' WHERE current_playoff_id = ?")->execute([$playoffId]);

            // Auto-advance winner (and loser for 3rd place) to next round within the same user & category
            $round = $match['round'];
            $num   = (int)$match['match_number'];
            $cat   = $match['category'] ?? 'mens_doubles';

            if ($round === 'round_of_16') {
                $targetQf = (int)ceil($num / 2);
                $col = ($num % 2 === 1) ? 'team1_id' : 'team2_id';
                $pdo->prepare("UPDATE playoffs SET $col = ? WHERE user_id = ? AND round = 'quarterfinals' AND match_number = ? AND category = ?")
                    ->execute([$winnerId, $userId, $targetQf, $cat]);
            } elseif ($round === 'quarterfinals') {
                if ($num === 1) {
                    $pdo->prepare("UPDATE playoffs SET team1_id = ? WHERE user_id = ? AND round = 'semifinals' AND match_number = 1 AND category = ?")->execute([$winnerId, $userId, $cat]);
                } elseif ($num === 2) {
                    $pdo->prepare("UPDATE playoffs SET team2_id = ? WHERE user_id = ? AND round = 'semifinals' AND match_number = 1 AND category = ?")->execute([$winnerId, $userId, $cat]);
                } elseif ($num === 3) {
                    $pdo->prepare("UPDATE playoffs SET team1_id = ? WHERE user_id = ? AND round = 'semifinals' AND match_number = 2 AND category = ?")->execute([$winnerId, $userId, $cat]);
                } elseif ($num === 4) {
                    $pdo->prepare("UPDATE playoffs SET team2_id = ? WHERE user_id = ? AND round = 'semifinals' AND match_number = 2 AND category = ?")->execute([$winnerId, $userId, $cat]);
                }
            } elseif ($round === 'semifinals') {
                if ($num === 1) {
                    $pdo->prepare("UPDATE playoffs SET team1_id = ? WHERE user_id = ? AND round = 'finals' AND match_number = 1 AND category = ?")->execute([$winnerId, $userId, $cat]);
                    $pdo->prepare("UPDATE playoffs SET team1_id = ? WHERE user_id = ? AND round = 'third_place' AND match_number = 1 AND category = ?")->execute([$loserId, $userId, $cat]);
                } elseif ($num === 2) {
                    $pdo->prepare("UPDATE playoffs SET team2_id = ? WHERE user_id = ? AND round = 'finals' AND match_number = 1 AND category = ?")->execute([$winnerId, $userId, $cat]);
                    $pdo->prepare("UPDATE playoffs SET team2_id = ? WHERE user_id = ? AND round = 'third_place' AND match_number = 1 AND category = ?")->execute([$loserId, $userId, $cat]);
                }
            }

            echo json_encode(['message' => 'Playoff score saved and winner advanced!']);
            break;
        }
        break;

    case 'DELETE':
        $category = $_GET['category'] ?? 'mens_doubles';
        $pdo->prepare("DELETE FROM playoffs WHERE user_id = ? AND category = ?")->execute([$userId, $category]);
        echo json_encode(['message' => 'Playoffs bracket cleared.']);
        break;
}
?>
