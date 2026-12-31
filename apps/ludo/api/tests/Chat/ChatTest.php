<?php

declare(strict_types=1);

namespace Ludo\Tests\Chat;

use Ludo\Chat\MessageReported;
use Ludo\Tests\Support\RoomTestCase;

/**
 * Discussion d'une partie (S3-05, US-15 et US-16) : écrire, lire, signaler.
 * L'envoi signé du webhook lui-même est couvert par WebhookTest (INT-HMAC-01).
 */
final class ChatTest extends RoomTestCase
{
    /** INT-CHAT-01 : un message écrit est lu par les autres joueurs, texte brut et auteur compris. @case INT-CHAT-01 */
    public function testMembersShareTheConversation(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $this->assertSame([200, ['data' => []]], $this->read('sami_7', $game));

        // Risque R09 : le texte est stocké et renvoyé tel quel, l'échappement a lieu à l'affichage.
        $xss = '<img src=x onerror=alert(1)>';
        $posted = $this->say('lina_3', $game, '  ' . $xss . "\n");
        $this->clock->advance('+5 seconds');
        $this->say('sami_7', $game, 'Bien joué 👏');

        $message = [
            'id' => $this->path($posted['json'], 'id'),
            'author' => ['id' => $this->ids['lina_3'], 'nickname' => 'lina_3', 'avatar' => ['id' => 1, 'code' => 'renard', 'label' => 'Renard']],
            'body' => $xss,
            'isHidden' => false,
            'createdAt' => '2027-01-15T18:00:00+00:00',
        ];
        $this->assertSame([201, $message], [$posted['status'], $posted['json']]);
        [$status, $list] = $this->read('sami_7', $game);
        $this->assertSame([200, $message, 'Bien joué 👏'], [$status, $this->path($list, 'data.0'), $this->path($list, 'data.1.body')]);
    }

    /** INT-CHAT-01 : message vide, trop long ou d'un mauvais type : 422 et rien d'enregistré. @case INT-CHAT-01 */
    public function testInvalidMessagesAreRefused(): void
    {
        $game = $this->room('lina_3');
        $cases = [
            ['', 'required', 'Ce champ est obligatoire.'],
            ["  \n\t ", 'required', 'Ce champ est obligatoire.'],
            ["\u{200B}\u{202E}\u{00A0}", 'required', 'Ce champ est obligatoire.'],
            [null, 'required', 'Ce champ est obligatoire.'],
            [str_repeat('é', 281), 'max_length', '280 caractères au plus.'],
            [42, 'string', 'Doit être un texte.'],
            [['a'], 'string', 'Doit être un texte.'],
        ];
        foreach ($cases as [$body, $rule, $text]) {
            $response = $this->say('lina_3', $game, $body);
            $label = json_encode($body, JSON_THROW_ON_ERROR);
            $this->assertRefused(422, 'VALIDATION_FAILED', $response, $label);
            $this->assertSame([[$rule], [$text]], [$this->path($response['json'], 'error.details.fields.body'), $this->path($response['json'], 'error.details.messages.body')], $label);
        }
        $this->assertSame(0, $this->scalar('SELECT COUNT(*) FROM messages'));

        // 280 caractères, pas 280 octets.
        $this->assertSame(201, $this->say('lina_3', $game, str_repeat('é', 280))['status']);
    }

    /** INT-CHAT-01 : caractères de contrôle et de sens d'écriture retirés, blancs réduits, emoji composé gardé. @case INT-CHAT-01 */
    public function testInvisibleCharactersAreFiltered(): void
    {
        $game = $this->room('lina_3');
        $cases = [
            "a\u{0000}b\u{0007}c" => 'abc',
            "deux\r\n\n lignes\tet  espaces" => 'deux lignes et espaces',
            "\u{202E}envers\u{202C} \u{2066}isolé\u{2069}" => 'envers isolé',
            '👩‍🚀 prête' => '👩‍🚀 prête',
        ];
        foreach ($cases as $sent => $stored) {
            $this->assertSame([201, $stored], [($response = $this->say('lina_3', $game, $sent))['status'], $this->path($response['json'], 'body')]);
        }
    }

    /** INT-CHAT-01 : réservé aux joueurs de la partie ; après un abandon on lit encore, on n'écrit plus. @case INT-CHAT-01 */
    public function testOnlyMembersReadAndWrite(): void
    {
        $game = $this->readyRoom('lina_3', 'sami_7', 'noe_4');
        $this->say('lina_3', $game, 'Bonjour');
        $this->signUp('intrus_9');

        $this->assertRefused(403, 'NOT_A_MEMBER', $this->list('intrus_9', $game), 'lecture');
        $this->assertRefused(403, 'NOT_A_MEMBER', $this->say('intrus_9', $game, 'Coucou'), 'écriture');
        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->list('lina_3', 999999), 'partie inconnue');
        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->say('lina_3', 999999, 'Coucou'), 'partie inconnue');
        $this->assertSame(401, $this->call('GET', "/api/games/$game/messages")['status']);
        $this->assertSame(401, $this->call('POST', "/api/games/$game/messages", ['body' => 'Coucou'])['status']);

        $this->start('lina_3', $game);
        $this->leave('noe_4', $game);
        $this->assertSame(200, $this->list('noe_4', $game)['status']);
        $this->assertRefused(403, 'NOT_A_MEMBER', $this->say('noe_4', $game, 'Je reviens'), 'après un abandon');

        $this->db->execute("UPDATE games SET status = 'finished', turn_deadline = NULL, finished_at = started_at WHERE id = ?", [$game]);
        $this->assertSame(201, $this->say('lina_3', $game, 'Bien joué')['status'], 'après la fin');
        $this->db->execute("UPDATE games SET status = 'cancelled', turn_deadline = NULL WHERE id = ?", [$game]);
        $this->assertRefused(404, 'GAME_NOT_FOUND', $this->say('lina_3', $game, 'Coucou'), 'salle fermée');
        $this->assertSame(2, $this->scalar('SELECT COUNT(*) FROM messages'));
    }

    /** SYNC-04 : un message change l'ETag de la discussion, jamais la version de la partie. @case SYNC-04 */
    public function testMessagesDoNotTouchTheGameVersion(): void
    {
        $game = $this->readyRoom('lina_3', 'sami_7', 'noe_4');
        $this->start('lina_3', $game);
        $version = $this->version($game);
        $etag = $this->list('sami_7', $game)['headers']['etag'] ?? '';
        $this->assertSame([304, ''], $this->ifNoneMatch('sami_7', $game, $etag));

        $this->say('lina_3', $game, 'À toi !');

        $this->assertSame($version, $this->version($game));
        $this->assertSame(200, $this->ifNoneMatch('sami_7', $game, $etag)[0]);
        $this->assertSame(403, $this->ifNoneMatch($this->stranger(), $game, '*')[0], 'l\'appartenance passe avant le 304');
    }

    /** INT-CHAT-01 : seuls les 50 derniers messages sont renvoyés, du plus ancien au plus récent. @case INT-CHAT-01 */
    public function testOnlyTheLastFiftyAreListed(): void
    {
        $game = $this->room('lina_3');
        $this->db->execute(
            "INSERT INTO messages (game_id, user_id, body, created_at)
             SELECT ?, ?, 'n' || n, timestamptz '2027-01-15 18:00:00+00' + n * interval '1 second' FROM generate_series(1, 53) AS n",
            [$game, $this->ids['lina_3']],
        );
        $data = $this->list('lina_3', $game)['json']['data'] ?? [];
        $bodies = array_column(is_array($data) ? $data : [], 'body');
        $this->assertSame([50, 'n4', 'n53'], [count($bodies), $bodies[0] ?? null, $bodies[49] ?? null]);
    }

    /** INT-CHAT-01 : un message masqué garde sa place, sans son texte. @case INT-CHAT-01 */
    public function testHiddenMessageHasNoText(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        $id = $this->messageOf('lina_3', $game, 'gros mot');
        $this->db->execute("UPDATE messages SET hidden_at = now(), hidden_by = 'moderator' WHERE id = ?", [$id]);

        $response = $this->list('sami_7', $game);
        $this->assertSame([null, true], [$this->path($response['json'], 'data.0.body'), $this->path($response['json'], 'data.0.isHidden')]);
        $this->assertStringNotContainsString('gros mot', $response['raw']);
    }

    /** INT-CHAT-02 : 10 messages par minute et par joueur, puis 429 avec le délai. @case INT-CHAT-02 */
    public function testTooManyMessagesAreRefused(): void
    {
        $game = $this->room('lina_3', 'sami_7');
        for ($i = 1; $i <= 10; $i++) {
            $this->assertSame(201, $this->say('lina_3', $game, "Message $i")['status']);
        }
        $refused = $this->say('lina_3', $game, 'Message 11');
        $this->assertRefused(429, 'RATE_LIMITED', $refused, '11e message');
        $wait = (int) ($refused['headers']['retry-after'] ?? 0);
        $this->assertTrue($wait >= 1 && $wait <= 60, "Retry-After : $wait");
        $this->assertSame(10, $this->scalar('SELECT COUNT(*) FROM messages'));

        // Le compteur est propre à chaque joueur, et ne bloque pas la lecture.
        $this->assertSame(201, $this->say('sami_7', $game, 'Moi oui')['status']);
        $this->assertSame(200, $this->list('lina_3', $game)['status']);
        $this->clock->advance('+2 minutes');
        $this->assertSame(201, $this->say('lina_3', $game, 'De retour')['status']);
    }

    /** INT-CHAT-03 : un signalement est enregistré et annoncé une seule fois par joueur. @case INT-CHAT-03 */
    public function testReportIsRecordedOncePerPlayer(): void
    {
        $this->record(MessageReported::class);
        $game = $this->room('lina_3', 'sami_7', 'noe_4');
        $id = $this->messageOf('lina_3', $game, 'gros mot');

        $first = $this->report('sami_7', $id, 'insult');
        $this->assertSame([201, ['messageId' => $id, 'reason' => 'insult', 'createdAt' => '2027-01-15T18:00:00+00:00']], [$first['status'], $first['json']]);
        $this->assertRefused(409, 'ALREADY_REPORTED', $this->report('sami_7', $id, 'spam'), 'deuxième signalement');
        $this->db->execute("UPDATE messages SET ai_verdict = 'toxic', ai_checked_at = now() WHERE id = ?", [$id]);
        $this->assertSame(201, $this->report('noe_4', $id, 'other')['status']);

        $this->assertSame([[$id, $game, 1, 'to_review', '18:00:00'], [$id, $game, 2, 'toxic', '18:00:00']], array_map(
            static fn (object $event): array => $event instanceof MessageReported
                ? [$event->messageId, $event->gameId, $event->reportCount, $event->aiVerdict, $event->reportedAt->format('H:i:s')]
                : [],
            $this->events,
        ));
        $this->assertSame(2, $this->scalar('SELECT COUNT(*) FROM message_reports WHERE message_id = ?', [$id]));
    }

    /** INT-CHAT-03 : signalements impossibles, sans trace ni événement. @case INT-CHAT-03 */
    public function testInvalidReportsAreRefused(): void
    {
        $this->record(MessageReported::class);
        $game = $this->room('lina_3', 'sami_7');
        $id = $this->messageOf('lina_3', $game, 'Bonjour');

        $this->assertRefused(422, 'OWN_MESSAGE', $this->report('lina_3', $id, 'spam'), 'son propre message');
        $this->assertRefused(403, 'NOT_A_MEMBER', $this->report($this->stranger(), $id, 'spam'), 'hors de la partie');
        $this->assertRefused(404, 'MESSAGE_NOT_FOUND', $this->report('sami_7', 999999, 'spam'), 'message inconnu');
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->report('sami_7', $id, 'ennui'), 'motif inconnu');
        $this->assertRefused(422, 'VALIDATION_FAILED', $this->report('sami_7', $id, null), 'motif absent');
        $this->assertSame(401, $this->call('POST', "/api/messages/$id/reports", ['reason' => 'spam'])['status']);

        $this->assertSame([[], 0], [$this->events, $this->scalar('SELECT COUNT(*) FROM message_reports')]);
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function say(string $name, int $game, mixed $body): array
    {
        return $this->call('POST', "/api/games/$game/messages", ['body' => $body], $this->as($name));
    }

    private function messageOf(string $name, int $game, string $body): int
    {
        $id = $this->path($this->say($name, $game, $body)['json'], 'id');

        return is_int($id) ? $id : 0;
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function list(string $name, int $game): array
    {
        return $this->call('GET', "/api/games/$game/messages", null, $this->as($name));
    }

    /** @return array{int, array<string, mixed>} */
    private function read(string $name, int $game): array
    {
        $response = $this->list($name, $game);

        return [$response['status'], $response['json']];
    }

    /** @return array{int, string} statut et corps */
    private function ifNoneMatch(string $name, int $game, string $etag): array
    {
        $response = $this->call('GET', "/api/games/$game/messages", null, $this->as($name) + ['If-None-Match' => $etag]);

        return [$response['status'], $response['raw']];
    }

    /** @return array{status: int, json: array<string, mixed>, headers: array<string, string>, raw: string} */
    private function report(string $name, int $message, ?string $reason): array
    {
        return $this->call('POST', "/api/messages/$message/reports", ['reason' => $reason], $this->as($name));
    }

    private function stranger(): string
    {
        $this->signUp('intrus_9');

        return 'intrus_9';
    }
}
