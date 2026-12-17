<?php

declare(strict_types=1);

namespace {
    if (!function_exists('__')) {
        function __($text, $domain = 'default')
        {
            return $text;
        }
    }

    if (!function_exists('_e')) {
        function _e($text, $domain = 'default'): void
        {
            echo $text;
        }
    }

    if (!function_exists('esc_attr')) {
        function esc_attr($text)
        {
            return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
        }
    }

    if (!function_exists('esc_html')) {
        function esc_html($text)
        {
            return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
        }
    }

    if (!function_exists('esc_textarea')) {
        function esc_textarea($text)
        {
            return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8', false);
        }
    }

    if (!function_exists('esc_url')) {
        function esc_url($url)
        {
            return htmlspecialchars((string) $url, ENT_QUOTES, 'UTF-8', false);
        }
    }

    if (!function_exists('wp_strip_all_tags')) {
        function wp_strip_all_tags($text, $remove_breaks = false)
        {
            $text = strip_tags((string) $text);
            if ($remove_breaks) {
                $text = preg_replace('/[\r\n\t ]+/', ' ', $text);
            }

            return trim($text);
        }
    }

    if (!function_exists('wp_kses_post')) {
        function wp_kses_post($text)
        {
            return $text;
        }
    }

    if (!function_exists('wp_json_encode')) {
        function wp_json_encode($data, $flags = 0, $depth = 512)
        {
            return json_encode($data, $flags, $depth);
        }
    }

    if (!function_exists('wp_parse_args')) {
        function wp_parse_args($args, $defaults = [])
        {
            if (is_object($args)) {
                $parsed = get_object_vars($args);
            } elseif (is_array($args)) {
                $parsed = $args;
            } else {
                parse_str((string) $args, $parsed);
            }

            return array_merge($defaults, $parsed);
        }
    }

    if (!function_exists('apply_filters')) {
        function apply_filters($tag, $value, ...$args)
        {
            return $GLOBALS['wwp_test_filters'][$tag] ?? $value;
        }
    }

    if (!function_exists('do_action')) {
        function do_action($tag, ...$args): void
        {
            $GLOBALS['wwp_test_actions'][$tag][] = $args;
        }
    }

    if (!function_exists('_doing_it_wrong')) {
        function _doing_it_wrong($function, $message, $version): void
        {
            $GLOBALS['wwp_test_doing_it_wrong'][] = [
                'function' => $function,
                'message'  => $message,
                'version'  => $version,
            ];
        }
    }

    if (!function_exists('checked')) {
        function checked($checked, $current = true, $echo = true)
        {
            $result = ((string) $checked === (string) $current) ? ' checked="checked"' : '';
            if ($echo) {
                echo $result;
            }

            return $result;
        }
    }

    if (!function_exists('selected')) {
        function selected($selected, $current = true, $echo = true)
        {
            $result = ((string) $selected === (string) $current) ? ' selected="selected"' : '';
            if ($echo) {
                echo $result;
            }

            return $result;
        }
    }

    if (!function_exists('wp_required_field_indicator')) {
        function wp_required_field_indicator()
        {
            return ' *';
        }
    }

    if (!function_exists('wp_create_nonce')) {
        function wp_create_nonce($action = -1)
        {
            return 'n-' . $action;
        }
    }

    if (!function_exists('wp_verify_nonce')) {
        function wp_verify_nonce($nonce, $action = -1)
        {
            return $nonce === 'n-' . $action ? 1 : false;
        }
    }

    if (!function_exists('get_categories')) {
        function get_categories($args = [])
        {
            return $GLOBALS['wwp_test_categories'] ?? [];
        }
    }

    if (!function_exists('get_category')) {
        function get_category($id)
        {
            return $GLOBALS['wwp_test_category_by_id'][$id] ?? null;
        }
    }

    if (!function_exists('get_pages')) {
        function get_pages($args = [])
        {
            return $GLOBALS['wwp_test_pages'] ?? [];
        }
    }

    if (!function_exists('wp_editor')) {
        function wp_editor($content, $editor_id, $settings = [])
        {
            echo '<div id="wp-' . $editor_id . '-wrap"><textarea>' . $content . '</textarea></div>';
        }
    }

    if (!class_exists('WP_Term')) {
        class WP_Term
        {
            public $term_id;
            public $name;
            public $slug;
            public $parent;
            public $level;
            public $children;

            public function __construct($term_id, $name, $slug = '', $parent = 0)
            {
                $this->term_id = $term_id;
                $this->name    = $name;
                $this->slug    = $slug;
                $this->parent  = $parent;
            }
        }
    }
}
