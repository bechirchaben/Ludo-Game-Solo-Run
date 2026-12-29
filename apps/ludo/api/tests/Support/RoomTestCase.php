<?php

declare(strict_types=1);

namespace Ludo\Tests\Support;

/**
 * Tests qui ont besoin d'une salle : comptes créés à la demande et appels de la salle
 * d'attente, chaque joueur étant désigné par son pseudonyme.
 */
abstract class RoomTestCase extends ApiTestCase
{
    private const PASSWORD = 'Un-Mot-De-Passe-27';

    /** @var array<string, int> pseudonyme → identifiant */
    protected array $ids = [];

    /** @var array<string, string> pseudonyme → jeton */
    protected array $tokens = [];

    /** Salle publique créée par le premier joueur ; les autres arrivent dans l'ordre. */
    protected function room(string $host, string ...$others): int
    {
        $this->signUp($host);
        $created = $this->call('POST', '/api/games', ['visibility' => 'public'], $this->as($host));
        $this->assertSame(201, $created['status']);
        $id = $this->path($created['json'], 'gameId');
        $game = is_int($id) ? $id : 0;
        foreach ($others as $name) {
            $this->join($name, $game);
        }

        return $game;
    }

    protected function readyRoom(string $host, string ...$others): int
    {
        $game = $this->room($host, ...$others);
        foreach ([$host, ...$others] as $name) {
            $this->ready($name, $game);
        }

        return $game;
    }

    protected function join(string $name, int $game): void
    {
        $this->signUp($name);
        $this->assertSame(200, $this->call('POST', '/api/games/join', ['gameId' => $game], $this->as($name))['status'], $name . ' arrive');
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    protected function ready(string $name, int $game, bool $isReady = true): array
    {
        return $this->call('POST', "/api/games/$game/ready", ['isReady' => $isReady], $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    protected function start(string $name, int $game): array
    {
        return $this->call('POST', "/api/games/$game/start", null, $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    protected function leave(string $name, int $game): array
    {
        return $this->call('POST', "/api/games/$game/leave", null, $this->as($name));
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    protected function state(string $name, int $game, ?string $since = null): array
    {
        return $this->call('GET', "/api/games/$game/state" . ($since === null ? '' : '?since=' . $since), null, $this->as($name));
    }

    /** @return array<string, string> */
    protected function as(string $name): array
    {
        return $this->bearer($this->tokens[$name] ?? throw new \LogicException('Compte inconnu : ' . $name));
    }

    protected function signUp(string $name): void
    {
        if (isset($this->tokens[$name])) {
            return;
        }
        // Une IP par compte : le compteur d'inscriptions (10 par minute) ne gêne pas le test.
        $this->ip = sprintf('203.0.113.%d', 20 + count($this->tokens));
        $response = $this->call('POST', '/api/auth/register', ['email' => $name . '@exemple.test', 'nickname' => $name, 'password' => self::PASSWORD]);
        $this->assertSame(201, $response['status'], 'Inscription de ' . $name);
        $id = $this->path($response['json'], 'user.id');
        $token = $this->path($response['json'], 'token');
        $this->ids[$name] = is_int($id) ? $id : 0;
        $this->tokens[$name] = is_string($token) ? $token : '';
    }

    protected function status(int $game): string
    {
        $status = $this->db->selectOne('SELECT status FROM games WHERE id = ?', [$game])['status'] ?? null;

        return is_string($status) ? $status : '';
    }

    protected function version(int $game): int
    {
        return $this->scalar('SELECT version FROM games WHERE id = ?', [$game]);
    }

    protected function host(int $game): int
    {
        return $this->scalar('SELECT host_user_id FROM games WHERE id = ?', [$game]);
    }

    /** @param array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} $response */
    protected function assertRefused(int $status, string $code, array $response, string $label): void
    {
        $this->assertSame([$status, $code], [$response['status'], $this->path($response['json'], 'error.code')], $label);
    }
}
