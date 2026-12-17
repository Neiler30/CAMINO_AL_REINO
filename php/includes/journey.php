<?php
declare(strict_types=1);
require_once __DIR__ . '/questions_repository.php';
require_once __DIR__.'/characters.php';

/** Read-only map adapter. Global IDs and unlocks remain owned by the game. */
function journey_catalog(): array
{
    $art = json_decode((string)file_get_contents(__DIR__ . '/../../data/saga-regions.json'), true, 512, JSON_THROW_ON_ERROR);    $landscapes = json_decode((string)file_get_contents(__DIR__ . '/../../data/saga-landscapes.json'), true, 512, JSON_THROW_ON_ERROR);
    $accents = ['Genesis'=>'Génesis','Exodo'=>'Éxodo','Levitico'=>'Levítico','Numeros'=>'Números','Josue'=>'Josué','Cronicas'=>'Crónicas','Nehemias'=>'Nehemías','Eclesiastes'=>'Eclesiastés','Isaias'=>'Isaías','Jeremias'=>'Jeremías','Amos'=>'Amós','Abdias'=>'Abdías','Jonas'=>'Jonás','Nahum'=>'Nahúm','Sofonias'=>'Sofonías','Zacarias'=>'Zacarías','Malaquias'=>'Malaquías','Galatas'=>'Gálatas','Filemon'=>'Filemón'];
    $books = [];
    foreach (questions_book_catalog() as $index => $book) {
        $style = $art['books'][$book['slug']] ?? null;
        if (!$style) {
            foreach ($art['groups'] as $group) {
                if ($book['order'] <= $group['through']) { $style = $group; break; }
            }
        }
        // Use the same mapping function as get_level_questions.php; do not renumber levels.
        $start = $index * 30 + 1;
        $landscape = $landscapes['books'][$book['slug']] ?? (in_array($style['themes'][0], ['sinai','desert','sea'], true) ? 'wilderness' : 'canaan');        $books[] = ['key'=>$book['slug'], 'name'=>strtr($book['name'], $accents), 'testament'=>$book['testament'], 'start'=>$start, 'count'=>30, 'themes'=>$style['themes'], 'labels'=>$style['labels'], 'segments'=>$style['segments'] ?? null, 'landscape'=>$landscape];
    }
    return ['books'=>$books, 'themes'=>$art['themes'], 'levelsPerRegion'=>(int)$art['levelsPerRegion'], 'landscapes'=>$landscapes];
}

function journey_avatar(string $avatar): string
{
    $allowed = character_ids();
    return in_array($avatar, $allowed, true) ? $avatar : 'peregrino';
}

function journey_progress(mysqli $conn, ?int $userId): array
{
    $data = ['loggedIn'=>false,'userId'=>null,'currentLevel'=>1,'progress'=>[], 'avatar'=>'peregrino'];
    if (!$userId) return $data;
    $stmt = $conn->prepare('SELECT level, avatar, player_id FROM users WHERE id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$user) return $data;
    $data['loggedIn'] = true;
    $data['userId'] = $user['player_id'];
    $data['currentLevel'] = max(1, (int)$user['level']);
    $data['avatar'] = journey_avatar((string)($user['avatar'] ?? 'peregrino'));    $assets = array_column(character_catalog(), 'assets', 'id')[$data['avatar']] ?? [];    $data['figure'] = [        'still' => $assets['still'] ?? character_asset('peregrino'),        'walk' => $assets['walk'] ?? null,    ];
    $stmt = $conn->prepare('SELECT level_id, stars FROM user_level_progress WHERE user_id = ?');
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $rows = $stmt->get_result();
    while ($row = $rows->fetch_assoc()) $data['progress'][(int)$row['level_id']] = (float)$row['stars'];
    $stmt->close();
    return $data;
}
