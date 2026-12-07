<?php
use Symfony\Component\DomCrawler\Crawler;
function validateMainSelector(Crawler $page, string $selector): array {
  try {
    $matches = $page->filter($selector);
  } catch (Throwable $error) {
    return [
      'valid' => false,
      'reason' => 'Invalid CSS selector',
    ];
  }

  if ($matches->count() === 0) {
    return [
      'valid' => false,
      'reason' => 'Selector matched nothing',
    ];
  }

  if ($matches->count() > 1) {
    return [
      'valid' => false,
      'reason' => 'Selector matched multiple elements',
    ];
  }

  $content = $matches->first();
  $text = trim($content->text('', true));

  $textLength = mb_strlen($text);
  $textStart = mb_strcut($text, 0, 500);
  $textEnd = mb_strcut($text, -500);
  $textPreveiw = ['length' => $textLength, 'preview' => $textStart . '...' . $textEnd];
  $paragraphs = $content->filter('p')->count();
  $headings = $content->filter('h1, h2, h3, h4')->count();
  $links = $content->filter('a')->count();

  $looksLikeNavigation = $content->filter('nav')->count() > 0;

  $valid =
    $textLength >= 500 &&
    $paragraphs >= 2 &&
    $headings >= 1 &&
    !$looksLikeNavigation;

  return [
    'valid' => $valid,
    'selector' => $selector,
    'text' => $textPreveiw,
    'paragraphs' => $paragraphs,
    'headings' => $headings,
    'links' => $links,
    'reason' => $valid
      ? 'Looks like main content'
      : 'Element may be incomplete',
  ];
}
