<?php

namespace HocusPocus;

use eftec\bladeone\BladeOne;

/**
 * Wraps BladeOne and registers all Hocus Pocus custom directives.
 */
class Engine
{
    private BladeOne $blade;

    /**
     * @param string|array $viewsPaths One or more directories containing *.blade.php files
     * @param string       $cachePath  Directory for compiled PHP files
     */
    public function __construct(string|array $viewsPaths, string $cachePath)
    {
        $mode = hp_is_dev_mode() ? BladeOne::MODE_DEBUG : BladeOne::MODE_AUTO;

        $this->blade = new BladeOne($viewsPaths, $cachePath, $mode);

        $this->registerDirectives();
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Render a Blade template and return the HTML string.
     *
     * @param string $templateName Template name in dot notation (e.g. "page-about",
     *                             "partials.hero") — relative to the views path.
     * @param array  $data         Variables to expose in the template.
     * @return string
     */
    public function run(string $templateName, array $data = []): string
    {
        // Make the template name available to FieldRegistry so ff()/ef() calls
        // are grouped under the right field group.
        FieldRegistry::setCurrentTemplate($templateName);

        try {
            $output = $this->blade->run($templateName, $data);
        } finally {
            FieldRegistry::clearCurrentTemplate();
        }

        return $output;
    }

    /**
     * Return the underlying BladeOne instance for advanced usage.
     */
    public function getBlade(): BladeOne
    {
        return $this->blade;
    }

    // -------------------------------------------------------------------------
    // Directive registration
    // -------------------------------------------------------------------------

    private function registerDirectives(): void
    {
        // @ef('key') / @ef('key', 'type')
        $this->blade->directive('ef', static function (string $expression): string {
            return "<?php ef({$expression}); ?>";
        });

        // @ff('key') / @ff('key', 'type')  — echoes the raw value
        $this->blade->directive('ff', static function (string $expression): string {
            return "<?php echo ff({$expression}); ?>";
        });

        // @repeater('key') — opens a while loop
        $this->blade->directive('repeater', static function (string $expression): string {
            return "<?php while(repeater({$expression})): ?>";
        });

        // @endrepeater — closes the while loop
        $this->blade->directive('endrepeater', static function (string $expression): string {
            return "<?php endwhile; ?>";
        });

        // @group('key') — enter ACF group context
        $this->blade->directive('group', static function (string $expression): string {
            return "<?php hp_group({$expression}); ?>";
        });

        // @endgroup — exit ACF group context
        $this->blade->directive('endgroup', static function (string $expression): string {
            return "<?php hp_endgroup(); ?>";
        });

        // @hasfield('key') — conditional: renders only when field has a value
        $this->blade->directive('hasfield', static function (string $expression): string {
            return "<?php if(ff({$expression})): ?>";
        });

        // @endhasfield
        $this->blade->directive('endhasfield', static function (string $expression): string {
            return "<?php endif; ?>";
        });

        // @fieldgroup('Label') — override the current field group name
        // Useful inside a template to split fields into multiple named groups.
        $this->blade->directive('fieldgroup', static function (string $expression): string {
            // Strip quotes so we get a raw string to pass to setCurrentTemplate
            $label = trim($expression, " '\"");
            return "<?php \\HocusPocus\\FieldRegistry::setCurrentTemplate(" . var_export($label, true) . "); ?>";
        });
    }
}
