<?php

declare(strict_types=1);

namespace Drupal\Tests\glossary_tooltip\Functional;

use Drupal\filter\Entity\FilterFormat;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;
use Drupal\taxonomy\Entity\Vocabulary;
use Drupal\taxonomy\TermInterface;
use Drupal\Tests\BrowserTestBase;
use Drupal\user\RoleInterface;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests glossary tooltips on node pages.
 *
 * @group glossary_tooltip
 */
#[Group('glossary_tooltip')]
final class GlossaryTooltipTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'node',
    'page_cache',
    'dynamic_page_cache',
    'glossary_tooltip',
  ];

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    FilterFormat::create([
      'format' => 'full_html',
      'name' => 'Full HTML',
      'filters' => [
        'glossary_tooltip' => ['status' => TRUE],
      ],
    ])->save();
    $this->drupalCreateContentType(['type' => 'page']);
    user_role_grant_permissions(RoleInterface::ANONYMOUS_ID, ['access content']);
  }

  /**
   * Creates a glossary term.
   */
  private function createTerm(string $name, string $description): TermInterface {
    $term = Term::create([
      'vid' => 'glossary',
      'name' => $name,
      'description' => $description,
    ]);
    $term->save();
    return $term;
  }

  /**
   * Creates a page with the given body.
   */
  private function createPage(string $body): NodeInterface {
    return $this->drupalCreateNode([
      'type' => 'page',
      'body' => ['value' => $body, 'format' => 'full_html'],
    ]);
  }

  /**
   * Tests the tooltips on a node page.
   */
  public function testTooltips(): void {
    // The vocabulary is created on install.
    $this->assertNotNull(Vocabulary::load('glossary'));

    $this->createTerm('Food', 'Short description.');
    $wet_food = $this->createTerm('Wet food', str_repeat('Long description. ', 10));
    $node = $this->createPage('<p>Wet food and food. <a href="/somewhere">Food</a></p>');

    $this->drupalGet($node->toUrl());
    $assert = $this->assertSession();

    // The longer term wins, the link stays unchanged.
    $assert->elementsCount('css', '.glossary-tooltip__trigger', 2);
    $assert->elementTextEquals('css', '.glossary-tooltip__trigger', 'Wet food');
    $this->assertSame('Food', $assert->elementExists('css', 'a[href="/somewhere"]')->getHtml());

    // Only the long description gets a "Read more" link to the term page.
    $assert->elementsCount('css', '.glossary-tooltip__more', 1);
    $assert->elementAttributeContains('css', '.glossary-tooltip__more', 'href', $wet_food->toUrl()->toString());
  }

  /**
   * Tests that term changes appear without clearing the cache.
   */
  public function testTermChangesWithoutCacheClear(): void {
    $term = $this->createTerm('Food', 'Original description.');
    $node = $this->createPage('<p>Food is here.</p>');
    $assert = $this->assertSession();

    $this->drupalGet($node->toUrl());
    $assert->pageTextContains('Original description.');

    $term->setDescription('Updated description.')->save();
    $this->drupalGet($node->toUrl());
    $assert->pageTextContains('Updated description.');

    $term->setUnpublished()->save();
    $this->drupalGet($node->toUrl());
    $assert->elementNotExists('css', '.glossary-tooltip');
  }

  /**
   * Tests the "first occurrence only" setting.
   */
  public function testSettingsForm(): void {
    $this->createTerm('Food', 'Something to eat.');
    $node = $this->createPage('<p>Food, food and food.</p>');
    $assert = $this->assertSession();

    $this->drupalGet($node->toUrl());
    $assert->elementsCount('css', '.glossary-tooltip__trigger', 3);

    $this->drupalLogin($this->drupalCreateUser(['administer site configuration']));
    $this->drupalGet('admin/config/content/glossary-tooltip');
    $this->submitForm(['highlight' => 'first'], 'Save configuration');
    $this->drupalLogout();

    $this->drupalGet($node->toUrl());
    $assert->elementsCount('css', '.glossary-tooltip__trigger', 1);
  }

}
