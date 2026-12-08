<?php

declare(strict_types=1);

namespace Drupal\Tests\glossary_tooltip\Unit;

use Drupal\glossary_tooltip\GlossaryProcessor;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the glossary text processor.
 *
 * @group glossary_tooltip
 */
#[Group('glossary_tooltip')]
final class GlossaryProcessorTest extends UnitTestCase {

  /**
   * Template variables passed for each highlighted term.
   */
  private array $variables = [];

  /**
   * Processes HTML with a few test terms.
   */
  private function process(string $html, bool $first_only = FALSE): string {
    $terms = [
      ['id' => 1, 'title' => 'Food', 'description' => 'Short description.', 'url' => '/taxonomy/term/1'],
      ['id' => 2, 'title' => 'Wet food', 'description' => str_repeat('Long description. ', 10), 'url' => '/taxonomy/term/2'],
      ['id' => 3, 'title' => 'Сухий корм', 'description' => 'Опис.', 'url' => '/taxonomy/term/3'],
    ];
    // Stands in for the glossary_tooltip template.
    $processor = new GlossaryProcessor(function (array $variables): string {
      $this->variables[] = $variables;
      return '<button>' . htmlspecialchars($variables['text']) . '</button>';
    });
    return $processor->process($html, $terms, $first_only);
  }

  /**
   * Returns the highlighted words.
   */
  private function highlighted(string $html): array {
    preg_match_all('#<button>(.*?)</button>#u', $html, $matches);
    return $matches[1];
  }

  /**
   * Tests matching: longest term, whole words, case, punctuation, languages.
   */
  public function testMatching(): void {
    $html = $this->process('<p>Wet food, FOOD and seafood. Наш сухий корм.</p>');
    $this->assertSame(['Wet food,', 'FOOD', 'сухий корм.'], $this->highlighted($html));
  }

  /**
   * Tests that links and code stay unchanged.
   */
  public function testLinksAreNotChanged(): void {
    $html = '<p><a href="/x">Food</a> <code>food</code></p>';
    $this->assertSame($html, $this->process($html));
  }

  /**
   * Tests the "first occurrence only" mode.
   */
  public function testFirstOccurrenceOnly(): void {
    $this->assertCount(3, $this->highlighted($this->process('<p>Food, food, food</p>')));
    $this->assertCount(1, $this->highlighted($this->process('<p>Food, food, food</p>', TRUE)));
  }

  /**
   * Tests the 100 character limit and the "Read more" flag.
   */
  public function testDescriptionLimit(): void {
    $this->process('<p>Food and wet food</p>');
    [$short, $long] = $this->variables;

    $this->assertFalse($short['is_truncated']);
    $this->assertTrue($long['is_truncated']);
    $this->assertLessThanOrEqual(100, mb_strlen($long['description']));
    $this->assertSame('/taxonomy/term/2', $long['url']);
  }

  /**
   * Tests that escaped text around a term is never turned into markup.
   */
  public function testTextStaysEscaped(): void {
    $html = $this->process('<p>&lt;img src=x onerror=alert(1)&gt; food</p>');
    $this->assertStringNotContainsString('<img', $html);
  }

}
