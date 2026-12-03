<?php declare(strict_types=1);

return [

    /*
     * The MCP servers exposed over HTTP, each behind bearer tokens, an OAuth login, or both.
     *
     * A server without authentication is not exposed at all, and its path answers 404: a server is
     * off in every environment until one of its tokens is set there, or OAuth turned on. Generate
     * a token with `openssl rand -hex 32`. Each token has a name, logged with its calls.
     *
     *     'admin' => [
     *         'server' => App\Mcp\AdminMcpServer::class,
     *         'path' => 'mcp/admin',
     *         'auth' => [
     *             'tokens' => [
     *                 'reporting' => env('REPORTING_MCP_TOKEN'),
     *             ],
     *         ],
     *         'requests_per_minute' => 60, // optional
     *     ],
     *
     * Behind OAuth, users log in with their account in the application, and the gate decides who
     * can connect. It needs Laravel Passport, see the README. Tokens can be added next to it, for
     * the bots that have no account: the gate does not apply to them.
     *
     *     'support' => [
     *         'server' => App\Mcp\SupportMcpServer::class,
     *         'path' => 'mcp/support',
     *         'auth' => [
     *             'oauth' => true,
     *             'gate' => 'useSupportMcp',
     *         ],
     *     ],
     */
    'servers' => [
        //
    ],

];
