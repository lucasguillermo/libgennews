<?php

require_once __DIR__ . '/lib.php';

if (isset($_GET['from'])) {
    $from = $_GET['from'];
} else {
    $from = '2015-01-01';
}
if (isset($_GET['to'])) {
    $to = $_GET['to'];
} else {
    $to = date('Y-m-d');
}

$query = http_build_query([
    'fields' => 'Author,Title,Year,Pages,Identifier,Language,Publisher,Extension,MD5,Filesize,Edition,Coverurl',
    'mode' => 'last',
    'timefirst' => $from,
    'timelast' => $to,
]);
$context = stream_context_create(['http' => ['timeout' => 15]]);
$page = file_get_contents(libgen_base_url() . '/json.php?' . $query, false, $context);
if ($page === false) {
    fail_request(502, 'Unable to load book data');
}
#file_put_contents('cache.json', $page);
#$page = file_get_contents('cache.json');

$books = json_decode($page, true);

$logdir = dirname(__FILE__) . '/logs';

for ($key = 0; $key < count($books); $key++) {
    $book = $books[$key];
    $score = 0;
    # PUBLISHER
    $publisher = strtolower($book['Publisher']);
    foreach (['springer', 'routledge'] as $w) {
        if (strpos($publisher, $w) !== FALSE) $score += 40;
    }
    foreach (['wiley', 'blackwell', 'cambridge', 'oxford', 'cengage', 'prentice', 'apress', 'reilly', 'palgrave', 'university', 'bloomsbury', 'packt'] as $w) {
        if (strpos($publisher, $w) !== FALSE) $score += 30;
    }
    foreach (['lippincott','brill'] as $w) {
        if (strpos($publisher, $w) !== FALSE) $score += 10;
    }
    # TITLE
    $title = strtolower($book['Title']);
    foreach (['neutzsky'] as $w) {
        if (strpos($title, $w) !== FALSE) $score += 100;
    }
    foreach (['heidegger', 'husserl', 'hegel', 'phenomenol', 'psychiatr', 'hallucination', 'psychos'] as $w) {
        if (strpos($title, $w) !== FALSE) $score += 75;
    }
    foreach (['philosophy', 'cognitive', 'companion', 'introduction', 'understanding', 'handbook', 'principles', 'comprehensive', 'textbook', 'consciousness', 'mind'] as $w) {
        if (strpos($title, $w) !== FALSE) $score += 50;
    }
    foreach (['python', 'javascript', 'clojure', 'haskell'] as $w) {
        if (strpos($title, $w) !== FALSE) $score += 20;
    }
    foreach (['psych', 'biolog', 'astronom', 'econom', 'math', 'language', 'sociolog', 'geography', 'geolog', 'medicine', 'surg', 'cardiol', 'dermatol', 'pharmacol', 'paediatr',
        'neuro', 'gastroen', 'rheuma', 'orthoped', 'radiol', 'system', 'theor', 'mysticis'] as $w) {
        if (strpos($title, $w) !== FALSE) $score += 10;
    }
    # LANGUAGE
    if (strpos(strtolower($book['Language']), 'english') === FALSE) $score -= 50;
    # EXTENSION
    $extension = strtolower($book['Extension']);
    if ($extension == 'pdf') {
        $score += 60;
    } elseif ($extension == 'chm') {
        $score += 10;
    } elseif ($extension == 'epub') {
        $score += 20;
    }
    # YEAR
    if ((is_numeric($book['Year'])) and (intval($book['Year']) < 2050)) {
        $score += intval($book['Year']) - 1980;
    }
    # SCORE OG q
    $books[$key]['score'] = $score;
    if (($book['Identifier']) and (preg_match('/[-0-9X]{10,}/', $book['Identifier'], $m))) {
        $books[$key]['q'] = str_replace('-', '', $m[0]);
    } else {
        $books[$key]['q'] = preg_replace("/[^-a-zA-Z0-9\. ]/", "", $book['Title']);
    }
}

usort($books, function ($a, $b) { return $b['score'] <=> $a['score']; });

echo "<!doctype html>\n";
echo "<head>\n";
echo "<meta charset=\"utf-8\" />\n";
echo "<title>Libgen News</title>";
echo "<link rel=\"icon\" href=\"favicon.ico\"/>\n";
echo "<link rel=\"stylesheet\" href=\"styles.css\" />\n";
echo "<script src=\"/lib/jQuery/jquery-2.1.3.min.js\"></script>\n";
echo "<script src=\"script.js\"></script>\n";
echo "</head>\n\n";

echo "<table>";
foreach ($books as $book) {
    if ($book['score'] > 50) {
        echo "<tr>";
        echo '<td class="cover"><a href="https://www.amazon.com/s?i=stripbooks&field-keywords=' . urlencode($book['q']) . '"><img src="' . htmlspecialchars(libgen_base_url() . '/covers/' . ($book['Coverurl'] ?? ''), ENT_QUOTES, 'UTF-8') . '"></a>';
        echo '<td class="data' . (file_exists($logdir.'/'.$book['MD5'].'.log') ? ' 2getstatus' : '') . '">';
        echo '<div class="score">[' . htmlspecialchars($book['score']) . "]</div>";
        echo '<div class="title"><a href="' . htmlspecialchars(libgen_base_url() . '/book/index.php?md5=' . urlencode($book['MD5']), ENT_QUOTES, 'UTF-8') . '">' . htmlspecialchars(strlen($book['Title']) > 130 ? substr($book['Title'],0,130)."..." : $book['Title']) . "</a></div>";
        echo '<div class="author">' . htmlspecialchars(strlen($book['Author']) > 130 ? substr($book['Author'],0,130)."..." : $book['Author']) . "</div>";
        echo '<div class="publishereditionyear">';
        echo '<span class="publisher">' . htmlspecialchars($book['Publisher']) . "</span>";
        if ($book['Edition']) echo '<span class="edition">' . htmlspecialchars($book['Edition']) . "</span>";
        echo '<span class="year">' . htmlspecialchars($book['Year']) . "</span>";
        echo '<span class="extension">' . htmlspecialchars($book['Extension']) . "</span>";
        echo '<span class="filesize">' . htmlspecialchars(number_format($book['Filesize'] / (1024*1024), 2, ',', '.')) . " MB</span>";
        echo '</div>';
        echo '<div><input type="text" value="' . htmlspecialchars($book['q'])  . '.' . $book['Extension'] . '"></div>';
        if ($book['Identifier']) echo '<div class="knap lookup" extension="' . $book['Extension'] . '" isbn="' . $book['q'] . '">lookup</div>';
        echo '<div class="knap fuzzfind">fuzzfind</div>';
        echo '<div class="knap down" md5="' . $book['MD5'] . '">down</div>';
    }
}
echo "</table>";