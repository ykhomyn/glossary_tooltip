<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\Hook;

use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for the Glossary Tooltip module.
 */
final class GlossaryTooltipHooks {

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'glossary_tooltip' => [
        'variables' => [
          'id' => NULL,
          'text' => NULL,
          'term' => NULL,
          'description' => NULL,
          'url' => NULL,
          'is_truncated' => FALSE,
        ],
      ],
    ];
  }

}
