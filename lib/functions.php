<?php
// lib/functions.php

function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function normalize_gejala_array($arr): array {
  if (!is_array($arr)) return [];
  $out = [];
  foreach ($arr as $x) {
    $x = strtoupper(trim((string)$x));
    if (preg_match('/^G\d{3}$/', $x)) $out[$x] = true;
  }
  return array_keys($out);
}

function get_candidate_rule_ids(PDO $pdo, array $ya, array $tidak): array {
  $ya = normalize_gejala_array($ya);
  $tidak = normalize_gejala_array($tidak);

  // 1) kandidat awal berdasarkan YA
  if (count($ya) > 0) {
    $place = implode(',', array_fill(0, count($ya), '?'));
    $sql = "
      SELECT r.id_rule
      FROM tb_rule r
      JOIN tb_rule_detail d ON d.id_rule = r.id_rule
      WHERE d.kode_gejala IN ($place)
      GROUP BY r.id_rule
      HAVING COUNT(DISTINCT d.kode_gejala) = ?
    ";
    $stmt = $pdo->prepare($sql);
    $params = array_merge($ya, [count($ya)]);
    $stmt->execute($params);
    $ids = array_map(fn($r) => (int)$r['id_rule'], $stmt->fetchAll());
  } else {
    $ids = array_map(fn($r) => (int)$r['id_rule'], $pdo->query("SELECT id_rule FROM tb_rule")->fetchAll());
  }

  if (count($ids) === 0) return [];

  // 2) buang yang melanggar TIDAK (rule yang mengandung gejala yang dijawab TIDAK)
  if (count($tidak) > 0) {
    $placeIds = implode(',', array_fill(0, count($ids), '?'));
    $placeTdk = implode(',', array_fill(0, count($tidak), '?'));

    $sqlV = "
      SELECT DISTINCT id_rule
      FROM tb_rule_detail
      WHERE id_rule IN ($placeIds)
        AND kode_gejala IN ($placeTdk)
    ";
    $stmtV = $pdo->prepare($sqlV);
    $stmtV->execute(array_merge($ids, $tidak));
    $viol = array_map(fn($r) => (int)$r['id_rule'], $stmtV->fetchAll());

    if (count($viol) > 0) {
      $violSet = array_fill_keys($viol, true);
      $ids = array_values(array_filter($ids, fn($id) => !isset($violSet[$id])));
    }
  }

  return $ids;
}

function get_rules_with_gejala_list(PDO $pdo, array $ruleIds = null): array {
  // return: id_rule, kode_rule, kode_penyakit, nama_penyakit, prioritas, required_count, gejala_list (csv)
  $where = "";
  $params = [];
  if (is_array($ruleIds)) {
    if (count($ruleIds) === 0) return [];
    $place = implode(',', array_fill(0, count($ruleIds), '?'));
    $where = "WHERE r.id_rule IN ($place)";
    $params = $ruleIds;
  }

  $sql = "
    SELECT
      r.id_rule, r.kode_rule, r.kode_penyakit, p.nama_penyakit, r.nama_rule, r.prioritas,
      COUNT(d.kode_gejala) AS required_count,
      GROUP_CONCAT(d.kode_gejala ORDER BY d.kode_gejala) AS gejala_list
    FROM tb_rule r
    JOIN tb_penyakit p ON p.kode_penyakit = r.kode_penyakit
    JOIN tb_rule_detail d ON d.id_rule = r.id_rule
    $where
    GROUP BY r.id_rule
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  return $stmt->fetchAll();
}

function pick_next_gejala(PDO $pdo, array $candidateRuleIds, array $asked): ?array {
  // pilih gejala yang paling "membelah" kandidat (mendekati N/2)
  $candidateRuleIds = array_values(array_unique(array_map('intval', $candidateRuleIds)));
  $asked = normalize_gejala_array($asked);

  if (count($candidateRuleIds) === 0) return null;

  $N = count($candidateRuleIds);
  $target = $N / 2.0;

  $placeIds = implode(',', array_fill(0, count($candidateRuleIds), '?'));
  $params = $candidateRuleIds;

  $notIn = "";
  if (count($asked) > 0) {
    $placeAsked = implode(',', array_fill(0, count($asked), '?'));
    $notIn = " AND d.kode_gejala NOT IN ($placeAsked) ";
    $params = array_merge($params, $asked);
  }

  $sql = "
    SELECT d.kode_gejala, g.gejala, COUNT(DISTINCT d.id_rule) AS cnt
    FROM tb_rule_detail d
    JOIN tb_gejala g ON g.kode_gejala = d.kode_gejala
    WHERE d.id_rule IN ($placeIds)
    $notIn
    GROUP BY d.kode_gejala
  ";

  $stmt = $pdo->prepare($sql);
  $stmt->execute($params);
  $rows = $stmt->fetchAll();

  if (count($rows) === 0) return null;

  $best = null;
  foreach ($rows as $r) {
    $cnt = (int)$r['cnt'];
    $diff = abs($cnt - $target);

    if ($best === null) {
      $best = ['kode_gejala'=>$r['kode_gejala'], 'gejala'=>$r['gejala'], 'cnt'=>$cnt, 'diff'=>$diff];
      continue;
    }

    $better =
      ($diff < $best['diff']) ||
      ($diff == $best['diff'] && $cnt > $best['cnt']); // tie-break: yang muncul lebih banyak dulu

    if ($better) $best = ['kode_gejala'=>$r['kode_gejala'], 'gejala'=>$r['gejala'], 'cnt'=>$cnt, 'diff'=>$diff];
  }

  return $best;
}

function score_rules(PDO $pdo, array $ya, array $tidak, array $ruleIds = null): array {
  // score = (matchYA - violatedTIDAK) / required_count  (clamp 0..1)
  $ya = normalize_gejala_array($ya);
  $tidak = normalize_gejala_array($tidak);

  $rules = get_rules_with_gejala_list($pdo, $ruleIds);

  $yaSet = array_fill_keys($ya, true);
  $tdkSet = array_fill_keys($tidak, true);

  foreach ($rules as &$r) {
    $req = explode(',', $r['gejala_list']);
    $required = (int)$r['required_count'];
    $match = 0;
    $viol = 0;

    foreach ($req as $g) {
      if (isset($yaSet[$g])) $match++;
      if (isset($tdkSet[$g])) $viol++;
    }

    $raw = $required > 0 ? (($match - $viol) / $required) : 0.0;
    $score = max(0.0, min(1.0, $raw));

    $r['match_count'] = $match;
    $r['viol_count'] = $viol;
    $r['score'] = $score;
  }
  unset($r);

  usort($rules, function($a,$b){
    // urut: score desc, prioritas desc, required_count desc
    if ($a['score'] != $b['score']) return ($b['score'] <=> $a['score']);
    if ((int)$a['prioritas'] != (int)$b['prioritas']) return ((int)$b['prioritas'] <=> (int)$a['prioritas']);
    return ((int)$b['required_count'] <=> (int)$a['required_count']);
  });

  return $rules;
}

function get_rule_gejala_detail(PDO $pdo, int $ruleId): array {
  $stmt = $pdo->prepare("
    SELECT d.kode_gejala, g.gejala
    FROM tb_rule_detail d
    JOIN tb_gejala g ON g.kode_gejala = d.kode_gejala
    WHERE d.id_rule = ?
    ORDER BY d.kode_gejala
  ");
  $stmt->execute([$ruleId]);
  return $stmt->fetchAll();
}

function count_gejala_in_rules(PDO $pdo, array $ruleIds, array $gejalaCodes): array {
  $ruleIds = array_values(array_unique(array_map('intval', $ruleIds)));
  $gejalaCodes = normalize_gejala_array($gejalaCodes);

  if (count($ruleIds) === 0 || count($gejalaCodes) === 0) return [];

  $placeIds = implode(',', array_fill(0, count($ruleIds), '?'));
  $placeG   = implode(',', array_fill(0, count($gejalaCodes), '?'));

  $sql = "
    SELECT kode_gejala, COUNT(DISTINCT id_rule) AS cnt
    FROM tb_rule_detail
    WHERE id_rule IN ($placeIds)
      AND kode_gejala IN ($placeG)
    GROUP BY kode_gejala
  ";
  $stmt = $pdo->prepare($sql);
  $stmt->execute(array_merge($ruleIds, $gejalaCodes));

  $out = [];
  foreach ($stmt->fetchAll() as $r) {
    $out[$r['kode_gejala']] = (int)$r['cnt'];
  }
  return $out;
}

function assert_konsultasi_milik_user(PDO $pdo, int $idK, int $idUser): void {
  $st = $pdo->prepare("SELECT id_user FROM tb_konsultasi WHERE id_konsultasi=? LIMIT 1");
  $st->execute([$idK]);
  $row = $st->fetch(PDO::FETCH_ASSOC);

  if (!$row || (int)$row['id_user'] !== $idUser) {
    http_response_code(403);
    exit("403 Forbidden");
  }
}
