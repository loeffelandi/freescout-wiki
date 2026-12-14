<?php

require __DIR__.'/bootstrap.php';

use Modules\Wiki\Support\SearchQuery;

$q = SearchQuery::fromMail('Re: Vacation days', "Hi,\nI need three days off next week.\n\n--\nJohn Doe\nCEO");
expect('subject cleaned', strpos($q, 'Re:') === false);
expect('body words kept', strpos($q, 'three') !== false && strpos($q, 'days') !== false);
expect('signature dropped', strpos($q, 'CEO') === false);

$quoted = SearchQuery::fromMail('Help', "Please reset my password.\n\n> On Monday wrote:\n> old text");
expect('quote dropped', strpos($quoted, 'old text') === false && strpos($quoted, 'reset') !== false);

$emptyBody = SearchQuery::fromMail('Only subject', '');
expect('empty body uses subject', $emptyBody === 'Only subject');

$html = SearchQuery::fromMail('X', '<p>Hello <b>world</b></p><br>More text');
expect('html stripped', strpos($html, '<') === false && strpos($html, 'Hello') !== false);

if ($failed) {
    fwrite(STDERR, "$failed failed\n");
    exit(1);
}
echo "All search query checks passed\n";
