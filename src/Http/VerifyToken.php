<?php declare(strict_types=1);

namespace BackofficeMcp\Http;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the bearer token of a request against the ones its server was registered with.
 *
 * The route carries a SHA-256 hash of each token as a middleware parameter, `name:hash`, rather
 * than the token itself, so that `route:list` and the route cache never hold the secret, and so
 * that the check still works when routes are cached and the configuration is not read at all.
 */
final class VerifyToken
{
    /**
     * The request attribute that holds the name of the token the request was authenticated with.
     */
    public const string ATTRIBUTE = 'backoffice-mcp.token';

    public function handle(Request $request, Closure $next, string ...$tokens): Response
    {
        if (! self::authenticate($request, $tokens)) {
            abort(401, 'Invalid token.');
        }

        return $next($request);
    }

    /**
     * Whether the bearer token of the request is one of the tokens, in which case its name is
     * recorded on the request.
     *
     * @param array<string> $tokens `name:hash` pairs, the name being empty for the unnamed `token`
     */
    public static function authenticate(Request $request, array $tokens): bool
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return false;
        }

        $hash = hash('sha256', $token);
        foreach ($tokens as $nameAndHash) {
            [$name, $tokenHash] = explode(':', $nameAndHash, 2) + [1 => ''];
            if (hash_equals($tokenHash, $hash)) {
                $request->attributes->set(self::ATTRIBUTE, $name);

                return true;
            }
        }

        return false;
    }
}
