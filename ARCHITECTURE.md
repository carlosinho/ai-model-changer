# Architecture

AI Model Changer is a single-file add-on plugin for the main WordPress AI plugin: [https://wordpress.org/plugins/ai/](https://wordpress.org/plugins/ai/).

It does not execute AI requests, manage connectors, or replace the AI plugin's feature settings. It only adds an admin UI for changing the AI plugin's shared preferred model lists through filters the AI plugin already exposes.

## Core Shape

- Main file: `ai-model-changer.php`
- Admin page: `Settings -> AI Models`
- Admin URL: `wp-admin/options-general.php?page=ai-model-changer`
- Settings group: `ai_model_changer`
- Stored option: `ai_model_changer_models`
- Required capability: `manage_options`

## Integration Points

The main AI plugin defines three preferred model lists in `includes/helpers.php`. This add-on hooks into those lists:

| Category | AI plugin filter | UI row |
| --- | --- | --- |
| Text generation | `wpai_preferred_text_models` | `text` |
| Image generation | `wpai_preferred_image_models` | `image` |
| Vision | `wpai_preferred_vision_models` | `vision` |

For text-generation features that use the shared ability helper, the relevant path in the main AI plugin is:

```text
{Feature ability}::get_prompt_builder()
-> Abstract_Ability::set_provider_model_preference()
-> get_preferred_models_for_text_generation()
-> wpai_preferred_text_models
```

That is why changing the `text` category affects multiple text-based AI plugin features when no more specific feature-level model override is set.

## Data Model

All settings are stored in one WordPress option:

```text
ai_model_changer_models
```

Shape:

```php
array(
	'text' => array(
		'provider' => 'openai',
		'model'    => 'gpt-4.1-mini',
	),
	'image' => array(
		'provider' => '',
		'model'    => '',
	),
	'vision' => array(
		'provider' => 'google',
		'model'    => 'gemini-2.5-flash',
	),
)
```

Empty `provider` or empty `model` means `Default`.

Provider values are allowlisted:

```text
anthropic
google
openai
```

Model values are sanitized as text but are **not validated against connector metadata.**

## Runtime Behavior

When the AI plugin asks for a preferred model list:

1. This plugin reads `ai_model_changer_models`.
2. It checks the matching category.
3. If both provider and model are set, it prepends that pair to the existing model list.
4. It removes an identical duplicate before prepending.
5. If either value is empty, it returns the original list unchanged.

The original AI plugin defaults remain in the list as fallbacks.

## Important Boundaries

This plugin changes shared category defaults. It does not override the main AI plugin's per-feature developer config.

The main AI plugin can read feature-specific options named like:

```text
wpai_feature_{$feature_id}_field_developer
```

If one of those is set for a feature, that feature-specific choice can take precedence over the preferred model list changed here.

## Failure Cases

- Invalid provider: sanitized to empty, category becomes `Default`.
- Empty model: category becomes `Default`.
- Unknown model ID: saved as text, but the AI plugin or connector may fail later when trying to use it.
- Missing main AI plugin: the settings page still exists, but the filters may not be consumed by anything.
- AI plugin changes filter names: this add-on stops affecting that category until updated.
- AI plugin changes settings page slug: menu placement may no longer be immediately after `Settings -> AI`.

## Maintenance When Main AI Plugin Gets Updated

Check these main AI plugin details:

- Preferred model filter names in `includes/helpers.php`
- Model category count and meaning
- AI settings page slug (so that the settings page for AI Models gets placed in the right spot)
- Precedence behavior in `Abstract_Ability::set_provider_model_preference()`
