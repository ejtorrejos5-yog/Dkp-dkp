<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../config/database.php';

$userId = requireAuthUserId();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

switch ($method) {
    case 'GET':
        if ($action === 'history') {
            // Get match history for a team (optionally filtered by category)
            $teamId = $_GET['team_id'] ?? null;
            $category = $_GET['category'] ?? null;
            $where = ["m.user_id = ?", "m.status = 'completed'"];
            $params = [$userId];
            if ($teamId) {
                $where[] = "(m.team1_id = ? OR m.team2_id = ?)";
                $params[] = $teamId;
                $params[] = $teamId;
            }
            if ($category) {
                $where[] = "m.category = ?";
                $params[] = $category;
            }
            $stmt = $pdo->prepare("
                SELECT m.*, 
                    CONCAT(t1.player1, ' / ', t1.player2) as team1_name,
                    CONCAT(t2.player1, ' / ', t2.player2) as team2_name,
                    b.name as bracket_name,
                    c.name as court_name
                FROM matches m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN brackets b ON m.bracket_id = b.id
                LEFT JOIN courts c ON m.court_id = c.id
                WHERE " . implode(' AND ', $where) . "
                ORDER BY m.played_at DESC
            ");
            $stmt->execute($params);
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        }

        if ($action === 'standings') {
            // Get standings per bracket with points tally and Head-to-Head (Winner Over the Other) tiebreaker
            $bracketId = $_GET['bracket_id'] ?? null;
            $category  = $_GET['category'] ?? null;
            $query = "
                SELECT 
                    t.id as team_id,
                    CONCAT(t.player1, ' / ', t.player2) as team_name,
                    t.player1,
                    t.player2,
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
                    ) as point_diff,
                    b.game_limit
                FROM teams t
                JOIN brackets b ON t.bracket_id = b.id
                LEFT JOIN matches m ON (m.team1_id = t.id OR m.team2_id = t.id)
            ";
            $where = ["t.user_id = ?", "t.is_checked_in = 1", "t.is_checked_out = 0"];
            $params = [$userId];
            if ($bracketId) { $where[] = "t.bracket_id = ?"; $params[] = $bracketId; }
            if ($category)  { $where[] = "t.category = ?";   $params[] = $category; }
            if ($where) $query .= " WHERE " . implode(' AND ', $where);
            $query .= " GROUP BY t.id, t.player1, t.player2, t.bracket_id, b.name, b.game_limit ORDER BY b.name, wins DESC, losses ASC, point_diff DESC, points_for DESC, games_played ASC";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Fetch all completed matches for Head-to-Head tiebreaker calculation
            $mWhere = ["user_id = ?", "status = 'completed'"];
            $mParams = [$userId];
            if ($bracketId) { $mWhere[] = "bracket_id = ?"; $mParams[] = $bracketId; }
            if ($category)  { $mWhere[] = "category = ?";   $mParams[] = $category; }
            $mStmt = $pdo->prepare("SELECT bracket_id, team1_id, team2_id, team1_score, team2_score FROM matches WHERE " . implode(' AND ', $mWhere));
            $mStmt->execute($mParams);
            $completedMatches = $mStmt->fetchAll(PDO::FETCH_ASSOC);

            // Index completed matches by bracket_id
            $matchesByBracket = [];
            foreach ($completedMatches as $cm) {
                $matchesByBracket[$cm['bracket_id']][] = $cm;
            }

            // Group rows by bracket_name to apply Winner-Over-the-Other (Head-to-Head) tiebreaker per bracket
            $byBracket = [];
            foreach ($rows as $r) {
                $r['team_id']        = (int)$r['team_id'];
                $r['bracket_id']     = (int)$r['bracket_id'];
                $r['games_played']   = (int)$r['games_played'];
                $r['wins']           = (int)$r['wins'];
                $r['losses']         = (int)$r['losses'];
                $r['points_for']     = (int)$r['points_for'];
                $r['points_against'] = (int)$r['points_against'];
                $r['point_diff']     = (int)$r['point_diff'];
                $r['game_limit']     = (int)$r['game_limit'];
                $r['is_tied']        = false;
                $r['tiebreak_status'] = '';
                $r['tiebreak_note']  = '';
                $byBracket[$r['bracket_name']][] = $r;
            }

            $finalStandings = [];
            foreach ($byBracket as $bName => $bTeams) {
                $bId = $bTeams[0]['bracket_id'];
                $bMatches = $matchesByBracket[$bId] ?? [];

                // Helper: find direct H2H result between teamA and teamB
                $getDirectH2H = function($idA, $idB) use ($bMatches) {
                    $aWins = 0; $bWins = 0; $aPts = 0; $bPts = 0; $played = 0;
                    foreach ($bMatches as $m) {
                        if ($m['team1_id'] == $idA && $m['team2_id'] == $idB) {
                            $played++;
                            $aPts += (int)$m['team1_score'];
                            $bPts += (int)$m['team2_score'];
                            if ($m['team1_score'] > $m['team2_score']) $aWins++;
                            elseif ($m['team2_score'] > $m['team1_score']) $bWins++;
                        } elseif ($m['team1_id'] == $idB && $m['team2_id'] == $idA) {
                            $played++;
                            $aPts += (int)$m['team2_score'];
                            $bPts += (int)$m['team1_score'];
                            if ($m['team2_score'] > $m['team1_score']) $aWins++;
                            elseif ($m['team1_score'] > $m['team2_score']) $bWins++;
                        }
                    }
                    return ['played' => $played, 'a_wins' => $aWins, 'b_wins' => $bWins, 'a_pts' => $aPts, 'b_pts' => $bPts];
                };

                // Group teams by (wins, losses)
                $wlGroups = [];
                foreach ($bTeams as $t) {
                    $key = $t['wins'] . '-' . $t['losses'];
                    $wlGroups[$key][] = $t;
                }

                // Sort group keys by wins DESC, losses ASC
                uksort($wlGroups, function($k1, $k2) {
                    [$w1, $l1] = array_map('intval', explode('-', $k1));
                    [$w2, $l2] = array_map('intval', explode('-', $k2));
                    if ($w1 !== $w2) return $w2 <=> $w1;
                    return $l1 <=> $l2;
                });

                $sortedBracketTeams = [];
                foreach ($wlGroups as $key => $group) {
                    if (count($group) > 1 && ($group[0]['wins'] > 0 || $group[0]['losses'] > 0)) {
                        // Compute mini-league Head-to-Head stats among tied teams in this group
                        $tiedIds = array_column($group, 'team_id');
                        $teamNameMap = [];
                        foreach ($group as $gt) {
                            $teamNameMap[$gt['team_id']] = $gt['team_name'];
                        }

                        $h2hStats = [];
                        foreach ($tiedIds as $tid) {
                            $h2hStats[$tid] = ['wins' => 0, 'losses' => 0, 'pf' => 0, 'pa' => 0, 'diff' => 0, 'beat' => [], 'lost_to' => []];
                        }

                        foreach ($bMatches as $m) {
                            $t1 = (int)$m['team1_id'];
                            $t2 = (int)$m['team2_id'];
                            if (in_array($t1, $tiedIds, true) && in_array($t2, $tiedIds, true)) {
                                $s1 = (int)$m['team1_score'];
                                $s2 = (int)$m['team2_score'];
                                $h2hStats[$t1]['pf'] += $s1;
                                $h2hStats[$t1]['pa'] += $s2;
                                $h2hStats[$t2]['pf'] += $s2;
                                $h2hStats[$t2]['pa'] += $s1;
                                if ($s1 > $s2) {
                                    $h2hStats[$t1]['wins']++;
                                    $h2hStats[$t2]['losses']++;
                                    $h2hStats[$t1]['beat'][] = "{$teamNameMap[$t2]} ({$s1}-{$s2})";
                                    $h2hStats[$t2]['lost_to'][] = "{$teamNameMap[$t1]} ({$s2}-{$s1})";
                                } elseif ($s2 > $s1) {
                                    $h2hStats[$t2]['wins']++;
                                    $h2hStats[$t1]['losses']++;
                                    $h2hStats[$t2]['beat'][] = "{$teamNameMap[$t1]} ({$s2}-{$s1})";
                                    $h2hStats[$t1]['lost_to'][] = "{$teamNameMap[$t2]} ({$s1}-{$s2})";
                                }
                            }
                        }
                        foreach ($tiedIds as $tid) {
                            $h2hStats[$tid]['diff'] = $h2hStats[$tid]['pf'] - $h2hStats[$tid]['pa'];
                        }

                        // Sort tied group:
                        // 1. Winner Over the Other (Head-to-Head wins among tied teams)
                        // 2. Direct H2H between two teams (if still tied)
                        // 3. Head-to-Head score differential
                        // 4. Overall point differential
                        // 5. Overall points scored
                        usort($group, function($a, $b) use ($h2hStats, $getDirectH2H) {
                            $sa = $h2hStats[$a['team_id']];
                            $sb = $h2hStats[$b['team_id']];
                            if ($sa['wins'] !== $sb['wins']) {
                                return $sb['wins'] <=> $sa['wins'];
                            }
                            $direct = $getDirectH2H($a['team_id'], $b['team_id']);
                            if ($direct['played'] > 0 && $direct['a_wins'] !== $direct['b_wins']) {
                                return $direct['b_wins'] <=> $direct['a_wins'];
                            }
                            if ($sa['diff'] !== $sb['diff']) {
                                return $sb['diff'] <=> $sa['diff'];
                            }
                            if ($sa['pf'] !== $sb['pf']) {
                                return $sb['pf'] <=> $sa['pf'];
                            }
                            if ($a['point_diff'] !== $b['point_diff']) {
                                return $b['point_diff'] <=> $a['point_diff'];
                            }
                            if ($a['points_for'] !== $b['points_for']) {
                                return $b['points_for'] <=> $a['points_for'];
                            }
                            return $a['games_played'] <=> $b['games_played'];
                        });

                        // Annotate tiebreak badge & note for UI clarity
                        foreach ($group as &$gt) {
                            $st = $h2hStats[$gt['team_id']];
                            $gt['is_tied'] = true;
                            $gt['h2h_wins'] = $st['wins'];
                            $gt['h2h_losses'] = $st['losses'];
                            $gt['h2h_diff'] = $st['diff'];
                            if ($st['wins'] > $st['losses']) {
                                $gt['tiebreak_status'] = 'H2H Winner';
                                $gt['tiebreak_note'] = 'Won H2H vs ' . implode(', ', $st['beat']);
                            } elseif ($st['losses'] > $st['wins']) {
                                $gt['tiebreak_status'] = 'H2H Loss';
                                $gt['tiebreak_note'] = 'Lost H2H vs ' . implode(', ', $st['lost_to']);
                            } else {
                                $gt['tiebreak_status'] = 'Tied';
                                $gt['tiebreak_note'] = ($st['wins'] > 0)
                                    ? 'Even H2H (' . $st['wins'] . '-' . $st['losses'] . ') • Diff ' . ($gt['point_diff'] >= 0 ? '+' : '') . $gt['point_diff']
                                    : 'No H2H played yet • Diff ' . ($gt['point_diff'] >= 0 ? '+' : '') . $gt['point_diff'];
                            }
                        }
                        unset($gt);
                    }

                    foreach ($group as $gt) {
                        $sortedBracketTeams[] = $gt;
                    }
                }

                foreach ($sortedBracketTeams as $st) {
                    $finalStandings[] = $st;
                }
            }

            echo json_encode($finalStandings);
            break;
        }

        if ($action === 'team_breakdown') {
            // Detailed score breakdown and tiebreak analysis for a specific team
            $teamId = $_GET['team_id'] ?? null;
            if (!$teamId) {
                http_response_code(400);
                echo json_encode(['error' => 'team_id is required']);
                break;
            }

            // Get team details
            $teamStmt = $pdo->prepare("
                SELECT t.id, CONCAT(t.player1, ' / ', t.player2) as team_name, t.bracket_id, b.name as bracket_name, b.game_limit
                FROM teams t
                JOIN brackets b ON t.bracket_id = b.id
                WHERE t.id = ?
            ");
            $teamStmt->execute([$teamId]);
            $team = $teamStmt->fetch(PDO::FETCH_ASSOC);

            if (!$team) {
                http_response_code(404);
                echo json_encode(['error' => 'Team not found']);
                break;
            }

            // Get all completed matches for this team
            $mStmt = $pdo->prepare("
                SELECT 
                    m.id as match_id,
                    m.played_at,
                    c.name as court_name,
                    CASE WHEN m.team1_id = ? THEN m.team1_score ELSE m.team2_score END as my_score,
                    CASE WHEN m.team1_id = ? THEN m.team2_score ELSE m.team1_score END as opp_score,
                    CASE WHEN m.team1_id = ? THEN (m.team1_score - m.team2_score) ELSE (m.team2_score - m.team1_score) END as score_diff,
                    CASE 
                        WHEN (m.team1_id = ? AND m.team1_score > m.team2_score) OR (m.team2_id = ? AND m.team2_score > m.team1_score) THEN 'WIN'
                        ELSE 'LOSS'
                    END as result,
                    CASE WHEN m.team1_id = ? THEN m.team2_id ELSE m.team1_id END as opp_id,
                    CASE WHEN m.team1_id = ? THEN CONCAT(t2.player1, ' / ', t2.player2) ELSE CONCAT(t1.player1, ' / ', t1.player2) END as opp_name
                FROM matches m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                LEFT JOIN courts c ON m.court_id = c.id
                WHERE (m.team1_id = ? OR m.team2_id = ?) AND m.status = 'completed'
                ORDER BY m.played_at ASC, m.id ASC
            ");
            $mStmt->execute([$teamId, $teamId, $teamId, $teamId, $teamId, $teamId, $teamId, $teamId, $teamId]);
            $matches = $mStmt->fetchAll(PDO::FETCH_ASSOC);

            // Compute summary tally
            $wins = 0;
            $losses = 0;
            $pointsFor = 0;
            $pointsAgainst = 0;
            foreach ($matches as $m) {
                if ($m['result'] === 'WIN') $wins++;
                else $losses++;
                $pointsFor += (int)$m['my_score'];
                $pointsAgainst += (int)$m['opp_score'];
            }
            $pointDiff = $pointsFor - $pointsAgainst;

            // Find all other teams in the same bracket to detect ties
            $bracketTeamsStmt = $pdo->prepare("
                SELECT 
                    t.id as team_id,
                    CONCAT(t.player1, ' / ', t.player2) as team_name,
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
                    END), 0) as points_against
                FROM teams t
                LEFT JOIN matches m ON (m.team1_id = t.id OR m.team2_id = t.id)
                WHERE t.bracket_id = ? AND t.id != ?
                GROUP BY t.id, t.player1, t.player2
            ");
            $bracketTeamsStmt->execute([$team['bracket_id'], $teamId]);
            $otherTeams = $bracketTeamsStmt->fetchAll(PDO::FETCH_ASSOC);

            $tiedTeams = [];
            foreach ($otherTeams as $ot) {
                if ((int)$ot['wins'] === $wins && (int)$ot['losses'] === $losses && ($wins > 0 || $losses > 0)) {
                    // Check head to head
                    $h2hStmt = $pdo->prepare("
                        SELECT m.*,
                            CASE WHEN m.team1_id = ? THEN m.team1_score ELSE m.team2_score END as my_score,
                            CASE WHEN m.team1_id = ? THEN m.team2_score ELSE m.team1_score END as opp_score
                        FROM matches m
                        WHERE ((m.team1_id = ? AND m.team2_id = ?) OR (m.team1_id = ? AND m.team2_id = ?))
                        AND m.status = 'completed'
                        LIMIT 1
                    ");
                    $h2hStmt->execute([$teamId, $teamId, $teamId, $ot['team_id'], $ot['team_id'], $teamId]);
                    $h2h = $h2hStmt->fetch(PDO::FETCH_ASSOC);

                    $h2hResult = null;
                    if ($h2h) {
                        $h2hResult = [
                            'played' => true,
                            'my_score' => (int)$h2h['my_score'],
                            'opp_score' => (int)$h2h['opp_score'],
                            'i_won' => (int)$h2h['my_score'] > (int)$h2h['opp_score']
                        ];
                    } else {
                        $h2hResult = ['played' => false];
                    }

                    $tiedTeams[] = [
                        'team_id' => $ot['team_id'],
                        'team_name' => $ot['team_name'],
                        'wins' => (int)$ot['wins'],
                        'losses' => (int)$ot['losses'],
                        'points_for' => (int)$ot['points_for'],
                        'points_against' => (int)$ot['points_against'],
                        'point_diff' => (int)$ot['points_for'] - (int)$ot['points_against'],
                        'h2h' => $h2hResult
                    ];
                }
            }

            echo json_encode([
                'team' => $team,
                'wins' => $wins,
                'losses' => $losses,
                'games_played' => count($matches),
                'points_for' => $pointsFor,
                'points_against' => $pointsAgainst,
                'point_diff' => $pointDiff,
                'matches' => $matches,
                'tied_teams' => $tiedTeams
            ]);
            break;
        }

        if ($action === 'waiting_queue') {
            $category = $_GET['category'] ?? 'mens_doubles';

            // Find teams currently playing on a court (in_progress round-robin or playoff)
            $busyIds = [];
            $b1 = $pdo->prepare("SELECT team1_id, team2_id FROM matches WHERE user_id = ? AND status = 'in_progress'");
            $b1->execute([$userId]);
            foreach ($b1->fetchAll(PDO::FETCH_ASSOC) as $r) { $busyIds[(int)$r['team1_id']] = true; $busyIds[(int)$r['team2_id']] = true; }
            $b2 = $pdo->prepare("SELECT team1_id, team2_id FROM playoffs WHERE user_id = ? AND status = 'in_progress'");
            $b2->execute([$userId]);
            foreach ($b2->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ($r['team1_id']) $busyIds[(int)$r['team1_id']] = true;
                if ($r['team2_id']) $busyIds[(int)$r['team2_id']] = true;
            }

            // Compute last activity & wait minutes for every active team in this category
            $tStmt = $pdo->prepare("
                SELECT t.id, t.bracket_id, b.name AS bracket_name,
                    CONCAT(t.player1, ' / ', t.player2) AS team_name,
                    COALESCE(
                        (SELECT MAX(m2.played_at) FROM matches m2 WHERE m2.user_id = t.user_id AND (m2.team1_id = t.id OR m2.team2_id = t.id) AND m2.status = 'completed'),
                        t.created_at
                    ) AS last_active_at,
                    TIMESTAMPDIFF(MINUTE,
                        COALESCE(
                            (SELECT MAX(m2.played_at) FROM matches m2 WHERE m2.user_id = t.user_id AND (m2.team1_id = t.id OR m2.team2_id = t.id) AND m2.status = 'completed'),
                            t.created_at
                        ),
                        NOW()
                    ) AS wait_minutes,
                    (SELECT COUNT(*) FROM matches m3 WHERE m3.user_id = t.user_id AND (m3.team1_id = t.id OR m3.team2_id = t.id) AND m3.status = 'completed') AS games_played
                FROM teams t
                JOIN brackets b ON t.bracket_id = b.id
                WHERE t.user_id = ? AND t.category = ? AND t.is_checked_in = 1 AND t.is_checked_out = 0
                ORDER BY wait_minutes DESC, games_played ASC, t.id ASC
            ");
            $tStmt->execute([$userId, $category]);
            $teamRows = $tStmt->fetchAll(PDO::FETCH_ASSOC);

            $teamMap = [];
            $waitingTeams = [];
            foreach ($teamRows as $tr) {
                $tid = (int)$tr['id'];
                $tr['id'] = $tid;
                $tr['wait_minutes'] = max(0, (int)$tr['wait_minutes']);
                $tr['games_played'] = (int)$tr['games_played'];
                $tr['is_playing'] = isset($busyIds[$tid]);
                $teamMap[$tid] = $tr;
                if (!$tr['is_playing']) {
                    $waitingTeams[] = $tr;
                }
            }

            // Pending matches where neither team is currently playing on a court
            $mStmt = $pdo->prepare("
                SELECT m.id, m.bracket_id, b.name AS bracket_name, m.team1_id, m.team2_id,
                    CONCAT(t1.player1, ' / ', t1.player2) AS team1_name,
                    CONCAT(t2.player1, ' / ', t2.player2) AS team2_name
                FROM matches m
                JOIN teams t1 ON m.team1_id = t1.id
                JOIN teams t2 ON m.team2_id = t2.id
                JOIN brackets b ON m.bracket_id = b.id
                WHERE m.user_id = ? AND m.status = 'pending' AND m.category = ? AND t1.is_checked_in = 1 AND t2.is_checked_in = 1 AND t1.is_checked_out = 0 AND t2.is_checked_out = 0
            ");
            $mStmt->execute([$userId, $category]);
            $pendingRows = $mStmt->fetchAll(PDO::FETCH_ASSOC);

            $queueMatches = [];
            foreach ($pendingRows as $pm) {
                $t1 = (int)$pm['team1_id'];
                $t2 = (int)$pm['team2_id'];
                if (isset($busyIds[$t1]) || isset($busyIds[$t2])) continue;
                $w1 = $teamMap[$t1]['wait_minutes'] ?? 0;
                $w2 = $teamMap[$t2]['wait_minutes'] ?? 0;
                $pm['team1_wait'] = $w1;
                $pm['team2_wait'] = $w2;
                $pm['max_wait']   = max($w1, $w2);
                $pm['total_wait'] = $w1 + $w2;
                $queueMatches[] = $pm;
            }

            usort($queueMatches, function($a, $b) {
                if ($a['max_wait'] !== $b['max_wait']) return $b['max_wait'] <=> $a['max_wait'];
                if ($a['total_wait'] !== $b['total_wait']) return $b['total_wait'] <=> $a['total_wait'];
                return $a['id'] <=> $b['id'];
            });

            echo json_encode([
                'waiting_teams' => $waitingTeams,
                'queue_matches' => $queueMatches
            ]);
            break;
        }

        if ($action === 'game_count') {
            // Get game count per team
            $teamId = $_GET['team_id'] ?? null;
            if ($teamId) {
                $stmt = $pdo->prepare("
                    SELECT 
                        t.id,
                        CONCAT(t.player1, ' / ', t.player2) as team_name,
                        COUNT(CASE WHEN m.status = 'completed' THEN 1 END) as games_played,
                        b.game_limit,
                        (b.game_limit - COUNT(CASE WHEN m.status = 'completed' THEN 1 END)) as games_remaining
                    FROM teams t
                    JOIN brackets b ON t.bracket_id = b.id
                    LEFT JOIN matches m ON (m.team1_id = t.id OR m.team2_id = t.id)
                    WHERE t.id = ?
                    GROUP BY t.id, t.player1, t.player2, b.game_limit
                ");
                $stmt->execute([$teamId]);
                echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
            }
            break;
        }

        // Default: get all matches for a bracket / category
        $bracketId = $_GET['bracket_id'] ?? null;
        $category  = $_GET['category'] ?? null;
        $query = "
            SELECT m.*, 
                CONCAT(t1.player1, ' / ', t1.player2) as team1_name,
                CONCAT(t2.player1, ' / ', t2.player2) as team2_name,
                b.name as bracket_name,
                c.name as court_name
            FROM matches m
            JOIN teams t1 ON m.team1_id = t1.id
            JOIN teams t2 ON m.team2_id = t2.id
            JOIN brackets b ON m.bracket_id = b.id
            LEFT JOIN courts c ON m.court_id = c.id
        ";
        $where = ["m.user_id = ?"];
        $params = [$userId];
        if ($bracketId) { $where[] = "m.bracket_id = ?"; $params[] = $bracketId; }
        if ($category)  { $where[] = "m.category = ?";   $params[] = $category; }
        if ($where) $query .= " WHERE " . implode(' AND ', $where);
        $query .= " ORDER BY b.name, m.status ASC, m.created_at ASC";
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'POST':
        if ($action === 'generate') {
            // Generate round robin matches for a single bracket OR all brackets ('all')
            $data = json_decode(file_get_contents('php://input'), true);
            $bracketId = $data['bracket_id'] ?? null;
            $category  = !empty($data['category']) ? $data['category'] : 'mens_doubles';
            if (!$bracketId) {
                http_response_code(400);
                echo json_encode(['error' => 'Bracket selection is required']);
                break;
            }

            if ($bracketId === 'all') {
                $targetBrackets = $pdo->query("SELECT id, name, game_limit FROM brackets ORDER BY name, id")->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $limitStmt = $pdo->prepare("SELECT id, name, game_limit FROM brackets WHERE id = ?");
                $limitStmt->execute([$bracketId]);
                $bRow = $limitStmt->fetch(PDO::FETCH_ASSOC);
                $targetBrackets = $bRow ? [$bRow] : [];
            }

            if (empty($targetBrackets)) {
                http_response_code(404);
                echo json_encode(['error' => 'Bracket not found']);
                break;
            }

            $teamsStmt = $pdo->prepare("SELECT id FROM teams WHERE user_id = ? AND bracket_id = ? AND category = ? AND is_checked_in = 1 AND is_checked_out = 0 ORDER BY id");
            $delStmt   = $pdo->prepare("DELETE FROM matches WHERE user_id = ? AND bracket_id = ? AND category = ? AND status = 'pending'");
            $existStmt = $pdo->prepare("
                SELECT COUNT(*) FROM matches 
                WHERE user_id = ? AND bracket_id = ? AND category = ?
                AND ((team1_id = ? AND team2_id = ?) OR (team1_id = ? AND team2_id = ?))
                AND status IN ('completed', 'in_progress')
            ");
            $countStmt = $pdo->prepare("
                SELECT COUNT(*) FROM matches 
                WHERE user_id = ? AND (team1_id = ? OR team2_id = ?) 
                AND status IN ('completed', 'in_progress')
            ");
            $insertStmt = $pdo->prepare("INSERT INTO matches (user_id, bracket_id, team1_id, team2_id, category) VALUES (?, ?, ?, ?, ?)");

            $matchesCreated = 0;
            $bracketsProcessed = 0;

            foreach ($targetBrackets as $bRow) {
                $bId = (int)$bRow['id'];
                $gameLimit = (int)$bRow['game_limit'];

                $teamsStmt->execute([$userId, $bId, $category]);
                $teams = $teamsStmt->fetchAll(PDO::FETCH_COLUMN);

                if (count($teams) < 2) {
                    if ($bracketId !== 'all') {
                        http_response_code(400);
                        echo json_encode(['error' => 'Need at least 2 checked-in teams in this category & bracket to generate matches']);
                        exit;
                    }
                    continue;
                }

                $bracketsProcessed++;
                $delStmt->execute([$userId, $bId, $category]);

                for ($i = 0; $i < count($teams); $i++) {
                    for ($j = $i + 1; $j < count($teams); $j++) {
                        $existStmt->execute([$userId, $bId, $category, $teams[$i], $teams[$j], $teams[$j], $teams[$i]]);
                        if ($existStmt->fetchColumn() == 0) {
                            $countStmt->execute([$userId, $teams[$i], $teams[$i]]);
                            $team1Games = $countStmt->fetchColumn();

                            $countStmt->execute([$userId, $teams[$j], $teams[$j]]);
                            $team2Games = $countStmt->fetchColumn();

                            if ($gameLimit === 0 || ($team1Games < $gameLimit && $team2Games < $gameLimit)) {
                                $insertStmt->execute([$userId, $bId, $teams[$i], $teams[$j], $category]);
                                $matchesCreated++;
                            }
                        }
                    }
                }
            }

            if ($bracketsProcessed === 0) {
                http_response_code(400);
                echo json_encode(['error' => 'Need at least 2 checked-in teams in at least one bracket to generate matches']);
                break;
            }

            $msg = $bracketId === 'all'
                ? "$matchesCreated matches generated across $bracketsProcessed bracket(s)!"
                : "$matchesCreated matches generated";
            echo json_encode(['message' => $msg, 'count' => $matchesCreated]);
            break;
        }

        // Record/update score
        $data = json_decode(file_get_contents('php://input'), true);
        if (empty($data['match_id'])) {
            http_response_code(400);
            echo json_encode(['error' => 'Match ID is required']);
            break;
        }

        // Check game limit before recording
        $matchStmt = $pdo->prepare("SELECT m.*, b.game_limit FROM matches m JOIN brackets b ON m.bracket_id = b.id WHERE m.id = ?");
        $matchStmt->execute([$data['match_id']]);
        $match = $matchStmt->fetch(PDO::FETCH_ASSOC);

        if (!$match) {
            http_response_code(404);
            echo json_encode(['error' => 'Match not found']);
            break;
        }

        if ($match['status'] === 'completed' || (int)$match['game_limit'] === 0) {
            // Allow updating completed matches or unlimited game limit
        } else {
            // Check limits for both teams
            foreach ([$match['team1_id'], $match['team2_id']] as $tid) {
                $countStmt = $pdo->prepare("SELECT COUNT(*) FROM matches WHERE (team1_id = ? OR team2_id = ?) AND status = 'completed'");
                $countStmt->execute([$tid, $tid]);
                if ($countStmt->fetchColumn() >= $match['game_limit']) {
                    http_response_code(400);
                    echo json_encode(['error' => "Game limit ({$match['game_limit']}) reached for one of the teams"]);
                    exit;
                }
            }
        }

        $stmt = $pdo->prepare("
            UPDATE matches 
            SET team1_score = ?, team2_score = ?, court_id = ?, status = 'completed', played_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([
            $data['team1_score'],
            $data['team2_score'],
            $data['court_id'] ?? null,
            $data['match_id']
        ]);

        // If court had this match active, clear it and set to available
        $pdo->prepare("UPDATE courts SET current_match_id = NULL, status = 'available' WHERE current_match_id = ?")->execute([$data['match_id']]);
        
        echo json_encode(['message' => 'Score recorded successfully']);
        break;
}
?>
