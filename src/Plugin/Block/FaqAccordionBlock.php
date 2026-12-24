<?php

declare(strict_types=1);

namespace Drupal\faq_schema\Plugin\Block;

use Drupal\Component\Serialization\Json;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * FAQ accordion with FAQPage structured data.
 */
#[Block(
  id: 'faq_schema_accordion',
  admin_label: new TranslatableMarkup('FAQ accordion'),
  category: new TranslatableMarkup('SEO'),
)]
final class FaqAccordionBlock extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'items' => [],
      'open_first' => TRUE,
      'add_schema' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $form['items'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Questions'),
      '#description' => $this->t('Write the question on one line and the answer below it. Leave an empty line between questions.'),
      '#default_value' => self::toText($this->configuration['items']),
      '#rows' => 14,
      '#required' => TRUE,
    ];
    $form['open_first'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Open the first question'),
      '#default_value' => $this->configuration['open_first'],
    ];
    $form['add_schema'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Add FAQ structured data'),
      '#description' => $this->t('Turn off if another FAQ on the same page already adds it.'),
      '#default_value' => $this->configuration['add_schema'],
    ];
    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockValidate($form, FormStateInterface $form_state): void {
    foreach (self::toBlocks((string) $form_state->getValue('items')) as $block) {
      if (!str_contains($block, "\n")) {
        $form_state->setErrorByName('items', $this->t('Add an answer to "@question".', ['@question' => $block]));
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['items'] = self::toItems((string) $form_state->getValue('items'));
    $this->configuration['open_first'] = (bool) $form_state->getValue('open_first');
    $this->configuration['add_schema'] = (bool) $form_state->getValue('add_schema');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $items = $this->configuration['items'];
    if (!$items) {
      return [];
    }

    $build = [
      '#theme' => 'faq_schema_accordion',
      '#items' => $items,
      '#open_first' => $this->configuration['open_first'],
      '#attached' => ['library' => ['faq_schema/accordion']],
    ];

    if ($this->configuration['add_schema']) {
      $build['#attached']['html_head'][] = [
        [
          '#type' => 'html_tag',
          '#tag' => 'script',
          '#attributes' => ['type' => 'application/ld+json'],
          // Json::encode() escapes <, >, & and quotes, so the text cannot
          // close the script tag.
          '#value' => Markup::create(Json::encode(self::toSchema($items))),
        ],
        'faq_schema',
      ];
    }

    return $build;
  }

  /**
   * Splits the text into blocks separated by empty lines.
   *
   * @return string[]
   *   One block per question.
   */
  private static function toBlocks(string $text): array {
    $text = trim(str_replace(["\r\n", "\r"], "\n", $text));
    return $text === '' ? [] : array_map('trim', preg_split('/\n\s*\n/', $text));
  }

  /**
   * Converts the form text into questions and answers.
   */
  private static function toItems(string $text): array {
    $items = [];
    foreach (self::toBlocks($text) as $block) {
      [$question, $answer] = array_map('trim', explode("\n", $block, 2)) + [1 => ''];
      $items[] = ['question' => $question, 'answer' => $answer];
    }
    return $items;
  }

  /**
   * Converts questions and answers back into the form text.
   */
  private static function toText(array $items): string {
    return implode("\n\n", array_map(
      static fn(array $item): string => $item['question'] . "\n" . $item['answer'],
      $items,
    ));
  }

  /**
   * Builds the FAQPage data.
   */
  private static function toSchema(array $items): array {
    return [
      '@context' => 'https://schema.org',
      '@type' => 'FAQPage',
      'mainEntity' => array_map(static fn(array $item): array => [
        '@type' => 'Question',
        'name' => $item['question'],
        'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['answer']],
      ], $items),
    ];
  }

}
