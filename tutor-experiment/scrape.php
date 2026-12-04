<?php

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Queue\Middleware\Skip;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpClient\HttpClient;


$url = 'https://developers.google.com/machine-learning/crash-course/linear-regression';

$client = HttpClient::create();

$response = $client->request('GET', $url);

$statusCode = $response->getStatusCode();
// $statusCode = 200
$contentType = $response->getHeaders()['content-type'][0];
// $contentType = 'application/json'

$html = $response->getContent();

$crawler = new Crawler($html);

$titleNode = $crawler->filter('h1.devsite-page-title');
$contentNode = $crawler->filter('.devsite-article-body');  //core content

$titleCount = $titleNode->count();
$contentCount = $contentNode->count();

if ($titleCount !== 1) {
  throw new RuntimeException(
    "Expected exactly one title node, found {$titleCount}."
  );
}
if ($contentCount !== 1) {
  throw new RuntimeException(
    "Expected exactly one content node, found {$titleCount}."
  );
}

$selectedText = trim($contentNode->text('', true));
$characterCount = mb_strlen($selectedText);
$preview = mb_substr($selectedText, 0, 500);
$title = trim($titleNode->getNode(0)->firstChild->textContent);

echo walk($contentNode);

function getMetaAttribute(Crawler $crawler, string $selector, string $attribute = ''): ?string {
  $nodes = $crawler->filter($selector);

  if ($nodes->count() === 0) {
    return null;
  }

  if ($attribute == '') {
    $value = $nodes->first()->text('', true);
  } else {
    $value = trim((string) $nodes->first()->attr($attribute));
  }

  

  return $value !== '' ? $value : null;
}

function getPageMetaData (Crawler $crawler): array {

  $canonicalUrl = getMetaAttribute($crawler,'link[rel="canonical"]', 'href');

  $provider = getMetaAttribute($crawler, 'meta[property="og:site_name"]', 'content');

  $language = getMetaAttribute($crawler, 'html', 'lang');

  $page_type = getMetaAttribute($crawler, 'meta[property="og:type"]', 'content');

  $browser_title = getMetaAttribute($crawler, 'title');

  $og_title = getMetaAttribute($crawler, 'meta[property="og:title"]', 'content');

  $description = getMetaAttribute($crawler, 'meta[name="description"]', 'content');

  $authur = getMetaAttribute($crawler, 'meta[name="author"]', 'content');

  $published_at = getMetaAttribute($crawler, 'meta[property="article:published_time"]', 'content');

  $source_last_updated = getMetaAttribute($crawler, 'meta[property="article:modified_time"]', 'content');

  $retrieved_at = date('d-m-Y');

  return [
    'canonicalUrl' => $canonicalUrl,
    'provider' => $provider,
    'language' => $language,
    'page_type' => $page_type,
    'browser_title' => $browser_title,
    'og_title' => $og_title,
    'description' => $description,
    'authur' => $authur,
    'published_at' => $published_at,
    'source_last_updated' => $source_last_updated,
    'retrieved_at' => $retrieved_at
  ];
    
}

function convertTable(Crawler $tableCrawler) {
  $headerRow = $tableCrawler->filter('thead > tr');

  if ($headerRow->count() !== 1) {
    throw new RuntimeException(
      'Expected exactly one table header row, found '
        . $headerRow->count()
        . '.'
    );
  }

  $headers = [];
  foreach ($headerRow->children('th') as $headerCell) {
    $headerCellCrawler = new Crawler($headerCell);

    $text = trim($headerCellCrawler->text('', true));

    $headers[] = $text;
  }

  $markdown = '| ' . implode(' | ', $headers) . " |\n";

  $separators = array_fill(0, count($headers), '---');
  $markdown .= '| ' . implode(' | ', $separators) . " |\n";

  foreach ($tableCrawler->filter('tbody > tr') as $rowIndex => $row) {
    $rowCrawler = new Crawler($row);
    $cells = [];

    foreach ($rowCrawler->children('td') as $cell) {
      $cellCrawler = new Crawler($cell);
      $text = trim($cellCrawler->text('', true));

      $cells[] = $text;
    }
    $markdown .= '| ' . implode(' | ', $cells) . " |\n";
  }
  return $markdown . "\n";
}
function walk(Crawler $node): String {
  $cleaned = '';

  foreach ($node->children() as $child) {
    $childCrawler = new Crawler($child);  
    switch ($child->nodeName) {
      // skip all this
      case 'devsite-key-takeaways-panel':
      case 'script':
      case 'devsite-feedback':
        continue 2;

      //gather metadata from aside
      case 'aside':
        $classes = preg_split(
          '/\s+/',
          trim($child->getAttribute('class')),
          -1,
          PREG_SPLIT_NO_EMPTY
        );
        if (in_array('time', $classes, true)) {
          $text = trim($childCrawler->text('', true));
          $cleaned .= "## Module information\n\n";
          $cleaned .= "{$text}\n\n";

          break;
        }
        if (in_array('objective', $classes, true)) {
          $cleaned .= "### Learning objectives\n\n";
          $cleaned .= walk($childCrawler);

          break;
        }

        if (in_array('prereqs', $classes, true)) {
          $cleaned .= "### Prerequisites\n\n";
          $cleaned .= walk($childCrawler);

          break;
        }

        if (in_array('key-term', $classes, true)) {
          $cleaned .= "## Key terms\n\n";
          $cleaned .= walk($childCrawler);

          break;
        }
        $cleaned .= walk($childCrawler);
        break;

        // walks down the usefull nodes
      case "h2":
        $text = trim($childCrawler->text('', true));
        $cleaned .= "## {$text}\n\n";
        break;
      case "h3":
        $text = trim($childCrawler->text('', true));
        $cleaned .= "### {$text}\n\n";
        break;
      case "table":
        $cleaned .= convertTable($childCrawler);
        break;
      case "p":
        $text = trim($childCrawler->text('', true));
        if ($text !== '') {
          $cleaned .= "{$text}\n\n";
        }
        break;
      case "ul":
        foreach ($childCrawler->children('li') as $items) {
          $itemCrawler = new Crawler($items);
          $text = trim($itemCrawler->text('', true));

          $cleaned .= "- {$text}\n";
        }
        $cleaned .= "\n";
        break;
      default:
        $cleaned .= walk($childCrawler);
        break;
    }
  }
  return $cleaned;


  
}

