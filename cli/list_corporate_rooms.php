<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Print eligible corporate room configuration rows for administrators.
 *
 * @package mod_zoom
 * @copyright 2026 RSMAX Consulting
 * @license http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);
require(__DIR__ . '/../../../config.php');
require_once(__DIR__ . '/../locallib.php');

foreach (zoom_webservice()->list_users() as $user) {
    if ((int) $user->type !== 2 || (!empty($user->status) && $user->status !== 'active')) {
        continue;
    }
    $name = trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? ''));
    $name = str_replace(["\r", "\n", '|'], ' ', $name ?: $user->email);
    echo $user->id . '|' . $user->email . '|' . $name . PHP_EOL;
}
