# FAQ Schema for Drupal

A block with an FAQ accordion and `FAQPage` structured data. Editors type plain text, and the module prints the accordion and the JSON-LD from the same source, so they never differ.

## Install

Copy the folder to `web/modules/custom/faq_schema`, then:

```bash
drush en faq_schema
```

## Use

1. Structure → Block layout → Place block → FAQ accordion.
2. Write the question on one line and the answer below it. Leave an empty line between questions:

```
How long does delivery take?
2-3 business days.

Can I return an order?
Yes, within 30 days.
```

The block also works in Layout Builder. The markup is in `templates/faq-schema-accordion.html.twig`, and a theme can override it.

One FAQ per page should add structured data. If there are several blocks on a page, leave the option on in one of them.

## Requirements

Drupal 10.2+ or 11

## License

MIT
