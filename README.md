# WP Customizer Framework

![CI](https://github.com/inc2734/wp-customizer-framework/workflows/CI/badge.svg)
[![Latest Stable Version](https://poser.pugx.org/inc2734/wp-customizer-framework/v/stable)](https://packagist.org/packages/inc2734/wp-customizer-framework)
[![License](https://poser.pugx.org/inc2734/wp-customizer-framework/license)](https://packagist.org/packages/inc2734/wp-customizer-framework)

A Framework of WordPress Customizer API.

## Install

In your theme directory.

```
$ composer require inc2734/wp-customizer-framework
```

## How to use
### Initialize
```
require_once( get_theme_file_path( '/vendor/autoload.php' ) );

new \Inc2734\WP_Customizer_Framework\Bootstrap(
  'handle' => 'main style sheet handle',
);
```

### Customizer
```
use Inc2734\WP_Customizer_Framework\Framework;

Framework::panel( 'panel-id', [
  'title' => 'panel-name',
] );

Framework::section( 'section-id', [
  'title' => 'section-name',
] );

Framework::control( 'type', 'control-id', [
  'label'   => 'Header Color',
  'default' => '#f00',
] );

$panel   = Framework::get_panel( 'panel-id' );
$section = Framework::get_section( 'section-id' );
$control = Framework::get_control( 'control-id' );

$control->join( $section )->join( $panel );
$control->partial( [
	'selector' => '.blogname',
] );
```

### Register settings before building the UI

Use `Framework::setting()` for defaults that the front end needs. Pass a callback to the static `Framework::register_ui()` method for controls, sections and panels.

```php
use Inc2734\WP_Customizer_Framework\Framework;

Framework::setting( 'accent-color', [
    'default' => '#cd162c',
] );

Framework::register_ui( static function () {
    $section = Framework::section( 'colors-custom', [
        'title' => __( 'Theme colors', 'my-theme' ),
    ] );
    $control = Framework::control( 'color', 'accent-color', [
        'label' => __( 'Accent color', 'my-theme' ),
    ] );
    $control->join( $section );
} );
```

The default is available to `get_theme_mod( 'accent-color' )` immediately. For an option, pass `'type' => 'option'` and read it with `get_option()`. Only an explicit, non-null default installs a default filter. A setting alone does not expose a writable WordPress Customizer setting. The bootstrap registers settings associated with controls.

The original `Framework::control()` syntax still creates a setting automatically. `Framework::get_setting( $id )` returns the shared setting or null. Arguments supplied through `setting()` take precedence over matching arguments passed to `control()`.

Changes made with `$control->set_setting_arg()` are visible on the shared setting until another control replaces it under the same ID. Use `$setting->set_arg()` or `$setting->set_args()` for changes that should survive control replacement.

The control supplies its type-specific sanitizer when no custom callback is provided. Passing an empty `sanitize_callback` to a setter restores the current control's type-specific sanitizer. Omitting the key from `$setting->set_args()` leaves the sanitizer unchanged.

#### When callbacks run

- In a Customizer preview, registration runs immediately so existing hooks can still access the controls. The bootstrap loads any queued callbacks before registering settings and controls with WordPress.
- Elsewhere, call `Framework::load_ui()` after all definition files have loaded and before reading controls or validating values that depend on the UI. No preview or WordPress Customizer manager is started. The caller is responsible for authorization and for filtering any data it exposes.
- The queue runs in registration order. Repeated or recursive calls do not replay completed callbacks. If a callback throws, the exception propagates and the next call retries that callback. Registrations after loading run immediately.

To change a deferred control, move the customization to the following action. It runs once after the queue finishes and before the bootstrap passes the controls to WordPress. A hook that runs earlier may find no control yet.

```php
add_action( 'inc2734_wp_customizer_framework_ui_loaded', static function () {
    $control = Framework::get_control( 'accent-color' );
    if ( $control ) {
        $control->set_args( [
            'label'    => __( 'Brand color', 'my-theme' ),
            'priority' => 20,
        ] );
    }
} );
```

`set_args()` calls `set_arg()` for each key. Use `set_extend_arg()` for extension arguments. Keep existing file overrides and load guards that intentionally suppress definitions. Replace preview-only guards with `register_ui()` when those definitions should be available outside the Customizer.

### Lazy control UI arguments

Use the optional `ui_args_callback` to build labels, descriptions, choices, and other UI arguments only when they are needed:

```php
Framework::control( 'select', 'layout', [
  'default' => 'wide',
  'ui_args_callback' => function () {
    return [
      'label' => __( 'Layout', 'my-theme' ),
      'choices' => [
        'wide' => __( 'Wide', 'my-theme' ),
        'narrow' => __( 'Narrow', 'my-theme' ),
      ],
    ];
  },
] );
```

The callback takes no arguments and returns an array. It runs once, when UI arguments are first read or the control is registered. Sanitizers that need choices also resolve it. `get_control()` still returns the original concrete control object; reading settings and defaults does not invoke the callback.

Supply all setting arguments, including `default`, `type`, `capability`, and sanitization callbacks, outside `ui_args_callback`. Setting arguments returned by the callback are ignored. Explicit UI arguments and values assigned with `set_arg()` or `set_extend_arg()` take precedence over deferred values, including assignments made before the callback runs. Existing controls without the callback retain their behavior.

### Set styles
```
use Inc2734\WP_Customizer_Framework\Style;

add_action(
  'inc2734_wp_customizer_framework_load_styles',
  function() {
    $accent_color = get_theme_mod( 'accent-color' );

    Style::attach(
      'The handle of enqueued style',
      [
        [
          'selectors'  => [
            '.page-title',
            '.strong',
          ],
          'properties' => [
            "color: {$accent_color}",
            "border-bottom-color: {$accent_color}",
          ],
          'media_query' => '@media (min-width: 768px)', // Optional
        ],
      ]
    );
  }
);
```

#### Using placeholder
```
use Inc2734\WP_Customizer_Framework\Style;

add_action(
  'inc2734_wp_customizer_framework_load_styles',
  function() {
    /**
     * Extend "btn-base" placeholder
     *
     * Style::extend( 'btn-base', [ '.btn-a' ] );
     */
    include_once( get_theme_file_path( '/css/btn-a.php' ) );

    /**
     * Extend "btn-base" placeholder
     *
     * Style::extend( 'btn-base', [ '.btn-b' ] );
     */
    include_once( get_theme_file_path( '/css/btn-b.php' ) );

    /**
     * Extend "btn-base" placeholder
     *
     * Style::extend( 'btn-base', [ '.btn-c' ] );
     */
    include_once( get_theme_file_path( '/css/btn-c.php' ) );
  }
);

add_action(
  'inc2734_wp_customizer_framework_after_load_styles',
  function() {
    Style::placeholder(
      'btn-base',
      function( $selectors ) {
        $accent_color = get_theme_mod( 'accent-color' );

        Style::attach(
          'The handle of enqueued style',
          [
            [
              'selectors'  => $selectors,
              'properties' => [ "border-color: {$accent_color}" ],
            ],
          ]
        );
      }
    );
  }
);
```
