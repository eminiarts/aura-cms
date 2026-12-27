<?php

namespace Aura\Base\Commands;

use PhpToken;

final class GeneratedClassName
{
    public static function isValid(string $name): bool
    {
        // PHP tokenizes scalar types as identifiers, but forbids them as class names.
        return preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $name)
            && PhpToken::tokenize('<?php '.$name)[1]->is(T_STRING)
            && ! in_array(strtolower($name), [
                'bool', 'false', 'float', 'int', 'iterable', 'mixed', 'never', 'null',
                'object', 'parent', 'self', 'string', 'true', 'void',
            ], true);
    }
}
