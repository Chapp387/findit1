<?php
/**
 * FindIt - Automatic matching of lost and found items.
 *
 * For a LOST item we look at every open FOUND item (and for a FOUND item at
 * every open LOST item) and give each candidate a score out of 100:
 *
 *   Rule                                              Points
 *   ------------------------------------------------  ------
 *   Same category                                       +40
 *   Same location                                       +20
 *   Shared keywords in title + description              +10 per word, max +30
 *     (common "stopwords" such as "the", "with" are ignored)
 *   Date proximity: found 0-14 days after it was lost   up to +10
 *     (same day = 10 points, losing 1 point every 1.5 days)
 *
 * Candidates scoring at least MATCH_THRESHOLD (40) are returned, best first.
 * Example: same category alone (40) is enough to be listed; a different
 * category needs location + strong keyword + date evidence (20+30+10 = 60).
 */

/** Words that carry no meaning for matching. */
const MATCH_STOPWORDS = [
    'a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'for', 'from', 'has', 'have', 'in', 'is', 'it',
    'its', 'my', 'near', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'were', 'with', 'i',
    'me', 'we', 'our', 'your', 'lost', 'found', 'item', 'left', 'very', 'some', 'one', 'there',
    'inside', 'around', 'about', 'please', 'small', 'big', 'new', 'old', 'got', 'saw', 'after',
    'before', 'when', 'which', 'who', 'not', 'but', 'all', 'can', 'will', 'just', 'also', 'into',
];

/**
 * Turn text into a list of unique, lower-case keywords.
 * "Black HP laptop charger!" -> ['black', 'hp', 'laptop', 'charger']
 */
function extract_keywords(string $text): array
{
    $text  = strtolower($text);
    $words = preg_split('/[^a-z0-9]+/', $text, -1, PREG_SPLIT_NO_EMPTY);

    $keywords = [];
    foreach ($words as $word) {
        // Keep words of 2+ characters ("hp", "id") that are not stopwords.
        if (strlen($word) >= 2 && !in_array($word, MATCH_STOPWORDS, true)) {
            $keywords[$word] = true;   // array keys = unique words
        }
    }
    return array_keys($keywords);
}

/**
 * Score how well two items (one lost, one found) match.
 * Returns ['score' => int, 'reasons' => string[]].
 */
function match_score(array $lost, array $found): array
{
    $score   = 0;
    $reasons = [];

    // 1. Same category: +40
    if ((int) $lost['category_id'] === (int) $found['category_id']) {
        $score += 40;
        $reasons[] = 'Same category';
    }

    // 2. Same location: +20
    if ((int) $lost['location_id'] === (int) $found['location_id']) {
        $score += 20;
        $reasons[] = 'Same location';
    }

    // 3. Keyword overlap: +10 for each shared word, at most +30
    $lostWords  = extract_keywords($lost['title'] . ' ' . $lost['description']);
    $foundWords = extract_keywords($found['title'] . ' ' . $found['description']);
    $shared     = array_values(array_intersect($lostWords, $foundWords));
    if ($shared) {
        $score += min(30, 10 * count($shared));
        $reasons[] = 'Shared words: ' . implode(', ', array_slice($shared, 0, 5));
    }

    // 4. Date proximity: found between 0 and 14 days after it was lost: up to +10
    $days = (strtotime($found['event_date']) - strtotime($lost['event_date'])) / 86400;
    if ($days >= 0 && $days <= 14) {
        $score += (int) round(10 - ($days / 1.5));   // 0 days = 10 ... 14 days = 1
        $reasons[] = $days == 0 ? 'Found the same day' : 'Found ' . (int) $days . ' day(s) after it was lost';
    }

    return ['score' => $score, 'reasons' => $reasons];
}

/**
 * Find possible matches for an item.
 *
 * Only "open" or "matched" items of the OPPOSITE type, reported by a
 * different user, are considered. Each result row is an item with two
 * extra keys: match_score and match_reasons. Sorted by score (highest first).
 */
function find_matches(array $item, int $limit = 5): array
{
    $oppositeType = $item['type'] === 'lost' ? 'found' : 'lost';

    $candidates = query(
        'SELECT i.id, i.type, i.title, i.description, i.category_id, i.location_id, i.event_date,
                i.photo, i.status, c.name AS category_name, l.name AS location_name
         FROM items i
         JOIN categories c ON c.id = i.category_id
         JOIN locations  l ON l.id = i.location_id
         WHERE i.type = ? AND i.status IN ("open", "matched") AND i.user_id <> ? AND i.id <> ?',
        [$oppositeType, $item['user_id'], $item['id']]
    )->fetchAll();

    $matches = [];
    foreach ($candidates as $candidate) {
        // match_score() always takes (lost, found) in that order.
        $result = $item['type'] === 'lost'
            ? match_score($item, $candidate)
            : match_score($candidate, $item);

        if ($result['score'] >= MATCH_THRESHOLD) {
            $candidate['match_score']   = $result['score'];
            $candidate['match_reasons'] = $result['reasons'];
            $matches[] = $candidate;
        }
    }

    // Highest score first.
    usort($matches, fn($a, $b) => $b['match_score'] <=> $a['match_score']);

    return array_slice($matches, 0, $limit);
}
