<?php

declare(strict_types=1);

namespace Drupal\glossary_tooltip\Plugin\Filter;

use Drupal\Component\Utility\Html;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\filter\Attribute\Filter;
use Drupal\filter\FilterProcessResult;
use Drupal\filter\Plugin\FilterBase;
use Drupal\filter\Plugin\FilterInterface;
use Drupal\glossary_tooltip\GlossaryProcessor;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Highlights glossary terms and shows their description in a tooltip.
 */
#[Filter(
  id: 'glossary_tooltip',
  title: new TranslatableMarkup('Glossary tooltips'),
  type: FilterInterface::TYPE_TRANSFORM_REVERSIBLE,
  weight: 100,
)]
final class GlossaryTooltipFilter extends FilterBase implements ContainerFactoryPluginInterface {

  /**
   * Machine name of the glossary vocabulary.
   */
  public const VOCABULARY_ID = 'glossary';

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly RendererInterface $renderer,
    private readonly ConfigFactoryInterface $configFactory,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('renderer'),
      $container->get('config.factory'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function process($text, $langcode): FilterProcessResult {
    $config = $this->configFactory->get('glossary_tooltip.settings');
    $processor = new GlossaryProcessor($this->renderTooltip(...));
    $processed = $processor->process($text, $this->loadTerms(), $config->get('highlight') === 'first');

    $result = new FilterProcessResult($processed);
    // The filtered text is cached; this tag clears it when any glossary term
    // is added, edited, unpublished or deleted.
    $result->addCacheTags(['taxonomy_term_list:' . self::VOCABULARY_ID]);
    $result->addCacheableDependency($config);
    $result->addAttachments(['library' => ['glossary_tooltip/tooltip']]);
    return $result;
  }

  /**
   * Loads the published glossary terms.
   */
  private function loadTerms(): array {
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $ids = $storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('vid', self::VOCABULARY_ID)
      ->condition('status', 1)
      ->execute();

    $terms = [];
    foreach ($storage->loadMultiple($ids) as $term) {
      $terms[] = [
        'id' => $term->id(),
        'title' => $term->getName(),
        'description' => trim(Html::decodeEntities(strip_tags((string) $term->getDescription()))),
        'url' => $term->toUrl()->toString(),
      ];
    }
    return $terms;
  }

  /**
   * Renders the glossary_tooltip template.
   */
  private function renderTooltip(array $variables): string {
    $build = ['#theme' => 'glossary_tooltip'];
    foreach ($variables as $name => $value) {
      $build['#' . $name] = $value;
    }
    return (string) $this->renderer->renderInIsolation($build);
  }

}
