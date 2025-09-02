<?php

namespace WpSettingsPageBoiler;
interface Setting
{
    function get_id(): string;
    function get_value(): mixed;
    function is_readonly(): bool;
    function is_required(): bool;
}