<?php
/**
 * Server render for the Cuplora Advisor block.
 *
 * @package Cuplora
 */

defined( 'ABSPATH' ) || exit;

// All values inside are escaped in Cuplora_Frontend::render().
echo Cuplora_Frontend::render(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
