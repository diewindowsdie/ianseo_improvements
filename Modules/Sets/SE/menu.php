<?php
/*
 * Menu entries for the Swedish rule set's own modules.
 *
 * IANSEO includes Modules/Sets/<set>/menu.php for EVERY competition, whatever its rules, and only one
 * folder deep (Common/Menu.php), so a module kept in a subfolder of the set is wired in from here.
 * Each module decides for itself whether it shows anything.
 *
 * SweFunctions: result export to the Swedish, Norwegian and Icelandic result databases. It lives under
 * the SE set but also serves competitions created under the NO and IS rule sets; its own menu.php
 * picks the federation from the competition's rule set.
 */
include(__DIR__ . '/SweFunctions/menu.php');
