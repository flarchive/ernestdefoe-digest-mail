<?php

// standards-ok: the namespace was Resofire\DigestMail\ until this release. Code, other extensions and stored strings
// (queued jobs) that still use that name keep working: each old name becomes an alias of the new class.
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'Resofire\\DigestMail\\', 20) === 0) {
        $current = 'ErnestDefoe\\DigestMail\\'.substr($class, 20);
        if (class_exists($current) || interface_exists($current) || trait_exists($current) || enum_exists($current)) {
            class_alias($current, $class);
        }
    }
});
