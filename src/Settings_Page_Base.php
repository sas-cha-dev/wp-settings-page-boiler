<?php

namespace WpSettingsPageBoiler;
abstract class Settings_Page_Base
{
    protected string $namespace;

    /**
     * @param string $namespace
     */
    public function __construct(string $namespace)
    {
        $this->namespace = $namespace;

        add_action('admin_menu', $this->add_admin_menu(...));
        add_action('admin_init', $this->controls(...));
    }

    /**
     * @return void
     * @hook
     */
    private function add_admin_menu()
    {
        add_options_page(
            $this->get_title(),
            $this->get_title(),
            $this->get_capability(),
            $this->get_settings_page_name(),
            $this->options_page(...)
        );
    }

    /**
     * @return void
     * @hook
     */
    protected function options_page()
    {
        ?>
        <div class="wrap">
            <h1><?= $this->get_title() ?></h1>

            <?php settings_errors(); ?>

            <form action="options.php" method="post">
                <?php
                settings_fields($this->get_option_group());
                do_settings_sections($this->get_settings_page_name());
                ?>

                <div style="margin-top: 20px;">
                    <?php submit_button('Einstellungen speichern'); ?>

                    <button type="button" id="reset-all-settings" class="button button-secondary"
                            style="margin-left: 10px;">
                        Alle Einstellungen zurücksetzen
                    </button>
                </div>
            </form>
        </div>

        <script>
        </script>
        <?php
    }

    abstract protected function controls(): void;

    //////////////////////////////////////
    ///             Controls
    //////////////////////////////////////

    ////////////////// Sections //////////////////

    protected string $currentSection = "";

    protected function start_section(string $id, string $title, array $args)
    {
        add_settings_section(
            $id,
            $title,
            $this->render_settings_section(...),
            $this->get_settings_page_name(),
            ['title' => $title, ...$args],
        );
        $this->currentSection = $id;
    }

    protected function end_section()
    {
        if (empty($this->currentSection))
            throw new \Exception('Cannot end a non-existing section');

        $this->currentSection = "";
    }

    /**
     * @param array{title: string, callback: callable} $args
     * @return void
     */
    protected function render_settings_section(array $args)
    {
        if (isset($args['callback']) && is_callable($args['callback']))
            call_user_func($args['callback'], $args);
        else
            echo '<p>' . $args['title'] . '</p>';
    }

    ////////////////// Controls //////////////////

    /**
     * @param Setting $setting
     * @param array{title: string, type: ControlType, autoUpdate: bool, description: string} $args
     * @return void
     */
    public function add_control(Setting $setting, array $args): void
    {
        if (empty(trim($this->currentSection)))
            throw new \Exception("You must start a section");

        $callback = match ($args['type']) {
            ControlType::TEXT => $this->render_text_field(...),
            ControlType::CHECKBOX => $this->render_checkbox_field(...),
        };

        if ($args['autoUpdate'] ?? false) {
            register_setting($this->get_settings_page_name(),
                $setting->get_id(),
                []);
        }

        add_settings_field(
            $setting->get_id(),
            $args['title'],
            $callback,
            $this->get_settings_page_name(),
            $this->currentSection,
            ['setting' => $setting, ...$args],
        );
    }

    /**
     * @param array{setting: Setting, description: string, type: string} $args
     * @return void
     */
    protected function render_text_field(array $args): void
    {
        $setting = $args['setting'] ?? null;
        if (!$setting)
            throw new \Exception('Setting not found');

        $value = esc_attr($setting->get_value());

        printf(
            '<input type="%s" id="%s" name="%s" value="%s" class="settings-text-field" %s %s />',
            $args['type'] ?? 'text',
            'text-' . $setting->get_id(),
            $setting->get_id(),
            $value,
            $setting->is_required() ? 'required' : '',
            wp_readonly($setting->is_readonly()),
        );

        if (!$setting->is_readonly()) {
            $this->render_description("This field is readonly.");
        }
        $this->render_description($args['description'] ?? "");
    }

    /**
     * @param array{setting: Setting, description: string,} $args
     * @return void
     */
    protected function render_checkbox_field(array $args): void
    {
        $setting = $args['setting'] ?? null;
        $value = $setting->get_value();

        printf(
            '<input type="checkbox" id="%s" name="%s" value="1" %s %s %s />',
            $setting->value,
            $setting->value,
            checked(1, $value, false),
            $setting->is_required() ? 'required' : '',
            disabled(!$setting->is_readonly() ? 'disabled' : ''),
        );

        if (!$setting->is_readonly()) {
            $this->render_description("This field is readonly.");
        }

        $this->render_description($args['description'] ?? "");
    }

    protected function render_description(mixed $description)
    {
        if (!is_string($description) || empty(trim($description))) {
            return;
        }

        printf(
            '<p class="settings-input-description">%s</p>',
            $description,
        );
    }

    ////////////////// Actions //////////////////

    /**
     * @param Setting $setting
     * @param array $args
     * @return void
     */
    protected function add_action_button(Setting $setting, array $args): void
    {
        // ToDo
    }

    //////////////////////////////////////
    ///             Getters
    //////////////////////////////////////

    protected function get_settings_page_name(): string
    {
        return $this->namespace . '-' . 'settings';
    }

    protected abstract function get_title(): string;

    protected function get_capability(): string
    {
        return "manage_options";
    }

    protected function get_option_group(): string
    {
        return $this->namespace . '-' . '-option-group';
    }
}