<?php declare(strict_types=1);

namespace BackofficeMcp;

/**
 * How a column, or a scope of the model, may be filtered on.
 */
enum Filter: string
{
    /** Matches the value exactly. */
    case Exact = 'exact';

    /** Matches the value anywhere in the column (`LIKE %value%`). */
    case Partial = 'partial';

    /**
     * Accepts a leading `>`, `<`, `>=`, `<=` or `<>` before the value, which is what makes date
     * ranges possible. Without one, it matches exactly.
     */
    case Operator = 'operator';

    /**
     * Calls the model's local scope named after the filter, in camel case, with the value as its
     * only argument: `has_iban` calls `scopeHasIban($query, $value)`. The condition is then
     * written in the application, which is how a computed column becomes filterable, or how a
     * filter can be offered without the column it reads being readable.
     */
    case Scope = 'scope';
}
