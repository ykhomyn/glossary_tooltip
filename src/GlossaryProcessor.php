<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip;

use Drupal\Component\Utility\Html;
use Drupal\Component\Utility\Unicode;

/**
 * Finds glossary terms in HTML and wraps them with tooltip markup.
 */
final class GlossaryProcessor {

  /**
   * Maximum length of the description shown in the tooltip.
   */
  public const DESCRIPTION_LIMIT = 100;

  /**
   * Text inside these elements is never changed.
   */
  private const SKIPPED_TAGS = ['a', 'button', 'code', 'pre', 'script', 'style', 'textarea'];

  /**
   * Constructs a GlossaryProcessor.
   *
   * @param \Closure $renderTooltip
   *   Returns the tooltip markup for the given template variables.
   */
  public function __construct(
    private readonly \Closure $renderTooltip,
  ) {}

  /**
   * Adds tooltips to the glossary terms found in the HTML.
   *
   * @param string $html
   *   The HTML.
   * @param array[] $terms
   *   Terms with the keys "id", "title", "description" and "url".
   * @param bool $first_only
   *   TRUE to highlight only the first occurrence of each term.
   *
   * @return string
   *   The processed HTML.
   */
  public function process(string $html, array $terms, bool $first_only = FALSE): string {
    $map = [];
    foreach ($terms as $term) {
      $key = $this->normalize($term['title']);
      if ($key !== '' && $term['description'] !== '' && !isset($map[$key])) {
        $map[$key] = $term;
      }
    }
    if ($map === []) {
      return $html;
    }

    // Longer terms go first, so a term that contains another one wins.
    // Spaces in a term match any whitespace, \p{L} keeps word boundaries
    // working for non-Latin text, and trailing punctuation is matched too.
    $titles = array_map('strval', array_keys($map));
    usort($titles, fn($a, $b) => mb_strlen($b) <=> mb_strlen($a));
    $titles = array_map(fn($title) => str_replace(' ', '\s+', preg_quote($title, '/')), $titles);
    $pattern = '/(?<![\p{L}\p{N}_])(?<term>' . implode('|', $titles) . ')(?![\p{L}\p{N}_])[,.;:!?…]*/iu';

    $document = Html::load($html);
    $seen = [];
    $changed = FALSE;
    foreach ($this->getTextNodes($document->getElementsByTagName('body')->item(0)) as $node) {
      $changed = $this->replaceInTextNode($node, $pattern, $map, $first_only, $seen) || $changed;
    }

    return $changed ? Html::serialize($document) : $html;
  }

  /**
   * Returns the text nodes of an element, skipping links, code etc.
   *
   * @return \DOMText[]
   *   The text nodes.
   */
  private function getTextNodes(\DOMNode $node): array {
    $nodes = [];
    foreach ($node->childNodes as $child) {
      if ($child instanceof \DOMText) {
        $nodes[] = $child;
      }
      elseif ($child instanceof \DOMElement && !in_array(strtolower($child->tagName), self::SKIPPED_TAGS, TRUE)) {
        $nodes = array_merge($nodes, $this->getTextNodes($child));
      }
    }
    return $nodes;
  }

  /**
   * Wraps the terms found in a text node with tooltips.
   *
   * The text around the terms is added with createTextNode(), so it is never
   * parsed as HTML.
   *
   * @return bool
   *   TRUE if the node was changed.
   */
  private function replaceInTextNode(\DOMText $node, string $pattern, array $map, bool $first_only, array &$seen): bool {
    $text = $node->nodeValue;
    if (!preg_match_all($pattern, $text, $matches, PREG_OFFSET_CAPTURE)) {
      return FALSE;
    }

    $document = $node->ownerDocument;
    $fragment = $document->createDocumentFragment();
    $offset = 0;

    foreach ($matches[0] as $i => [$matched, $position]) {
      $term = $map[$this->normalize($matches['term'][$i][0])] ?? NULL;
      if (!$term || ($first_only && isset($seen[$term['id']]))) {
        continue;
      }
      $seen[$term['id']] = TRUE;

      // Offsets from preg_match_all() are in bytes.
      $fragment->appendChild($document->createTextNode(substr($text, $offset, $position - $offset)));
      $fragment->appendChild($this->buildTooltip($document, $matched, $term));
      $offset = $position + strlen($matched);
    }

    if ($offset === 0) {
      return FALSE;
    }
    $fragment->appendChild($document->createTextNode(substr($text, $offset)));
    $node->parentNode->replaceChild($fragment, $node);
    return TRUE;
  }

  /**
   * Renders the tooltip for a term and returns it as DOM nodes.
   */
  private function buildTooltip(\DOMDocument $document, string $matched, array $term): \DOMDocumentFragment {
    $is_truncated = mb_strlen($term['description']) > self::DESCRIPTION_LIMIT;
    $markup = ($this->renderTooltip)([
      // Random, because the filtered text is cached per field.
      'id' => 'glossary-tooltip-' . bin2hex(random_bytes(4)),
      'text' => $matched,
      'term' => $term['title'],
      'description' => Unicode::truncate($term['description'], self::DESCRIPTION_LIMIT, TRUE, TRUE),
      'url' => $term['url'],
      'is_truncated' => $is_truncated,
    ]);

    $fragment = $document->createDocumentFragment();
    foreach (Html::load(trim($markup))->getElementsByTagName('body')->item(0)->childNodes as $child) {
      $fragment->appendChild($document->importNode($child, TRUE));
    }
    return $fragment;
  }

  /**
   * Lowercases a title and collapses whitespace, for comparing.
   */
  private function normalize(string $value): string {
    return mb_strtolower(trim(preg_replace('/\s+/u', ' ', $value)));
  }

}
