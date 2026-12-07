<?php

use Symfony\Component\DomCrawler\Crawler;


function contextChunk(String $html, Int $maxBytes = 3000): Generator {
  $promptPage = new Crawler($html);
  // filter the main content or body
  $scope = $promptPage->filter('main, [role="main"]');
  if ($scope->count() === 0) {
    $scope = $promptPage->filter('body');
  }

  $root = $scope->getNode(0);

  foreach (chunkHtml($root, $maxBytes) as $chunk) {
    // Use $message as the 'content' of one Ollama request per chunk
    $message = json_encode($chunk, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);

    yield $message;
  }
}

function chunkHtml(DOMElement $parent, int $maxBytes = 3000): Generator {  //save ram (array)
  
  //where the all of html come from
  $container = [ 
    'tag' => $parent->tagName,
    'id' => $parent->getAttribute('id'),
    'class' => $parent->getAttribute('class'),
  ];

  $buffer = '';

  foreach ($parent->childNodes as $child) {
    if ($child instanceof DOMComment) {
      continue; // skip comments
    }

    $html = $parent->ownerDocument->saveHTML($child); // save outer element of child

    // If the buffer is too big, yield it
    if ($buffer !== '' && strlen($buffer) + strlen($html) > $maxBytes) {
      yield ['container' => $container, 'html' => $buffer];  
      $buffer = '';  // start here on next loop and return array
    }

    if (strlen($html) <= $maxBytes) {
      $buffer .= $html;
    } elseif ($child instanceof DOMElement) {
      // This element is too big, so split its children instead
      foreach (chunkHtml($child, $maxBytes) as $chunk) {
        yield $chunk;
      }
    } else {
      // Split long  text 
      $text = $child->textContent;
      while ($text !== '') {
        $part = mb_strcut($text, 0, intdiv($maxBytes, 6), 'UTF-8');
        yield [
          'container' => $container,
          'html' => htmlspecialchars($part, ENT_NOQUOTES, 'UTF-8'),
        ];
        $text = substr($text, strlen($part));
      }
    }
  }

  if ($buffer !== '') {
    yield ['container' => $container, 'html' => $buffer];
  }
}
