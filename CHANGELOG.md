# Changelog

## 1.0.1

### Changed

- The values of the feed fields are normalized with a declared return type instead of `mixed` (PhpStorm: "Type can be
  narrowed").

## 1.0.0

### Added

- Product feed in the format of OpenAI for ChatGPT shopping per store view as JSON Lines in
  `pub/media/ai_product_feed/openai`, written by the full export of Infrangible Catalog Product Feed on a schedule
  and updated by its delta export.
- One row per product that can be bought; variants of configurable products with `group_id`, `variant_dict` and the
  values of their configurable product.
- Feed attributes for the fields of OpenAI, editable in Infrangible > AI Product Feed > OpenAI Feed Attributes, and the
  custom fields `openai_availability`, `openai_additional_image_urls` and `openai_product_category`.
- Settings for seller, brand, countries and returns; reviews as `review_count` and `star_rating`.
- Checks of the required fields and of prices, GTINs and weights before a row is written.
- Translations into 24 locales, unit tests, README.
