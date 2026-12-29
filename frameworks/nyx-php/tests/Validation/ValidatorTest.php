<?php

declare(strict_types=1);

namespace Nyx\Tests\Validation;

use Nyx\Http\DeferredTaskQueue;
use Nyx\Http\HttpException;
use Nyx\Http\JsonExceptionHandler;
use Nyx\Http\Kernel;
use Nyx\Http\Request;
use Nyx\Support\MemoryLogger;
use Nyx\Testing\TestCase;
use Nyx\Tests\Fixtures\CallableHandler;
use Nyx\Validation\RuleFactory;
use Nyx\Validation\RuleInterface;
use Nyx\Validation\ValidationException;
use Nyx\Validation\Validator;

/**
 * PHP-VAL-01 à 04 : le composant de validation (règles composables, patron Strategy).
 *
 * Les noms de règles sont ceux du contrat (contrat-api.md § 3) : required, string, min_length,
 * max_length, email, pattern, in, integer_between, uuid.
 */
final class ValidatorTest extends TestCase
{
    private Validator $validator;

    public function setUp(): void
    {
        $this->validator = new Validator(new RuleFactory());
    }

    /**
     * @case PHP-VAL-01
     * Critère du ticket : au moins 8 règles. Chacune des 10 règles du contrat, valeurs admises
     * et refusées (une règle ne lève jamais d'erreur PHP, quel que soit le type reçu).
     */
    public function testEachBuiltInRuleAcceptsAndRefuses(): void
    {
        $cases = [
            'required' => [['x', 0, '0', false, [1]], ['', []]],
            'string' => [['', 'abc', 'é'], [1, 1.5, true, ['a'], null]],
            'boolean' => [[true, false], [1, 0, 'true', '', null, []]],
            'min_length:3' => [['abc', 'éèà', 'abcd'], ['ab', 'é', 'éé', 123, ['a', 'b', 'c']]],
            'max_length:4' => [['', 'abcd', 'éèàù'], ['abcde', 'ééééé', 12345, []]],
            'email' => [['ada@example.org', 'a.b+c@sub.example.fr'], ['ada', 'ada@', '@example.org', 'a b@example.org', 42]],
            'pattern:/^[A-Za-z0-9_-]+$/' => [['Nyx_42', 'a-b'], ['a b', 'é', '', 12, ['x']]],
            'in:public,private' => [['public', 'private'], ['Public', 'other', '', 1, true, null]],
            'in:1,2,3' => [[1, 3, '2'], [4, '01', 1.0, true]],
            'integer_between:1,6' => [[1, 6, 3, '4'], [0, 7, 1.5, '1.0', '04', 'x', true, null, '']],
            'integer_between:-5,5' => [[-5, '-3', 0], [-6, '-0', '+1']],
            'uuid' => [['0f8fad5b-d9cb-469f-a165-70867728950e', '0F8FAD5B-D9CB-469F-A165-70867728950E'], ['0f8fad5b-d9cb-469f-a165-70867728950', 'z0000000-0000-0000-0000-000000000000', '0f8fad5bd9cb469fa16570867728950e', 1]],
        ];

        $factory = new RuleFactory();
        foreach ($cases as $spec => [$accepted, $refused]) {
            $rule = $factory->create($spec);
            foreach ($accepted as $value) {
                $this->assertTrue($rule->passes($value), $spec . ' doit accepter ' . var_export($value, true));
            }
            foreach ($refused as $value) {
                $this->assertFalse($rule->passes($value), $spec . ' doit refuser ' . var_export($value, true));
            }
        }
        $this->assertSame(
            ['required', 'string', 'boolean', 'min_length', 'max_length', 'email', 'pattern', 'in', 'integer_between', 'uuid'],
            $factory->names(),
        );
    }

    /**
     * @case PHP-VAL-02
     * Tous les champs sont vérifiés avant de répondre : une seule ValidationException
     * (422 VALIDATION_FAILED) porte, par champ, la règle en échec (details.fields, format du
     * contrat) et son message en français (details.messages). Pour un champ, la première règle
     * en échec suffit, dans l'ordre déclaré.
     */
    public function testAllFieldsAreReportedAtOnceWithFrenchMessages(): void
    {
        $data = ['nickname' => 'ab', 'email' => 'pas-un-email', 'avatar' => 9, 'code' => 'K7P2QX'];

        $error = $this->assertThrows(ValidationException::class, fn () => $this->validator->validate($data, $this->signupSpec()));

        $this->assertInstanceOf(HttpException::class, $error);
        $this->assertSame([422, 'VALIDATION_FAILED', 'Certains champs sont invalides.'], [$error->status, $error->errorCode, $error->getMessage()]);
        $this->assertSame([
            'nickname' => ['min_length'],
            'email' => ['email'],
            'password' => ['required'],
            'avatar' => ['in'],
        ], $error->fields);
        $this->assertSame([
            'nickname' => ['Au moins 3 caractères.'],
            'email' => ['Adresse e-mail invalide.'],
            'password' => ['Ce champ est obligatoire.'],
            'avatar' => ['Valeur non autorisée.'],
        ], $error->messages);
        $this->assertSame(['fields' => $error->fields, 'messages' => $error->messages], $error->details);

        // Par le noyau : le format d'erreur unique, sans journalisation (refus prévu).
        $logger = new MemoryLogger();
        $kernel = new Kernel(new CallableHandler(fn () => throw $error), new JsonExceptionHandler($logger), new DeferredTaskQueue($logger));
        $response = $kernel->handle(Request::create('POST', '/api/auth/register'));
        $body = json_decode($response->body, true);
        $this->assertSame(422, $response->status);
        $this->assertSame(['min_length'], $body['error']['details']['fields']['nickname']);
        $this->assertSame('Au moins 3 caractères.', $body['error']['details']['messages']['nickname'][0]);
        $this->assertCount(0, $logger->records());
    }

    /**
     * @case PHP-VAL-02
     * Données valides : seuls les champs décrits sont renvoyés (un champ en trop, comme
     * « isAdmin », est écarté) ; un champ facultatif absent ou null est omis sans erreur.
     * Le validateur ne transforme rien : la normalisation (espaces, casse) revient à l'appelant.
     */
    public function testValidDataIsReturnedWhitelisted(): void
    {
        $data = ['nickname' => 'Nyx_42', 'email' => 'ada@example.org', 'password' => 'correct horse battery', 'avatar' => null, 'isAdmin' => true];

        $this->assertSame(
            ['nickname' => 'Nyx_42', 'email' => 'ada@example.org', 'password' => 'correct horse battery'],
            $this->validator->validate($data, $this->signupSpec()),
        );
        $this->assertSame(['avatar' => 2], $this->validator->validate(['avatar' => 2], ['avatar' => ['in:1,2,3']]));
        $this->assertSame([], $this->validator->validate([], ['avatar' => ['in:1,2,3']]));
        $this->assertSame(['nickname' => ' Nyx '], $this->validator->validate(['nickname' => ' Nyx '], ['nickname' => ['required', 'string']]));
    }

    /**
     * @case PHP-VAL-02
     * « required » : champ absent, null, chaîne vide ou tableau vide → seule l'erreur
     * required est signalée (pas « string » ni « min_length » en plus). Un champ présent mais
     * du mauvais type s'arrête à sa première règle en échec.
     */
    public function testRequiredStopsTheFieldAndOnlyTheFirstFailureIsKept(): void
    {
        foreach ([[], ['nickname' => null], ['nickname' => ''], ['nickname' => []]] as $data) {
            $error = $this->assertThrows(ValidationException::class, fn () => $this->validator->validate($data, ['nickname' => ['required', 'string', 'min_length:3']]));
            $this->assertSame(['nickname' => ['required']], $error->fields);
        }

        $error = $this->assertThrows(ValidationException::class, fn () => $this->validator->validate(['nickname' => 12], ['nickname' => ['required', 'string', 'min_length:3']]));
        $this->assertSame(['nickname' => ['string']], $error->fields);
        $this->assertSame(['nickname' => ['Doit être un texte.']], $error->messages);
    }

    /**
     * @case PHP-VAL-03
     * Critère du ticket : règles personnalisées enregistrables. Une règle s'enregistre par
     * son nom avec une fabrique qui reçoit les paramètres, ou se passe directement en objet ;
     * son nom et son message apparaissent dans l'erreur comme ceux des règles fournies.
     */
    public function testCustomRulesCanBeRegisteredOrPassedAsObjects(): void
    {
        $factory = new RuleFactory();
        $factory->register('multiple_of', fn (array $params): RuleInterface => new class ((int) $params[0]) implements RuleInterface {
            public function __construct(private readonly int $step)
            {
            }

            public function name(): string
            {
                return 'multiple_of';
            }

            public function passes(mixed $value): bool
            {
                return is_int($value) && $value % $this->step === 0;
            }

            public function message(): string
            {
                return sprintf('Doit être un multiple de %d.', $this->step);
            }
        });
        $notReserved = new class implements RuleInterface {
            public function name(): string
            {
                return 'not_reserved';
            }

            public function passes(mixed $value): bool
            {
                return is_string($value) && !str_starts_with($value, 'supprime-');
            }

            public function message(): string
            {
                return 'Ce pseudonyme est réservé.';
            }
        };
        $validator = new Validator($factory);
        $spec = ['seconds' => ['required', 'multiple_of:15'], 'nickname' => ['required', 'string', $notReserved]];

        $this->assertSame(['seconds' => 30, 'nickname' => 'Nyx'], $validator->validate(['seconds' => 30, 'nickname' => 'Nyx'], $spec));

        $error = $this->assertThrows(ValidationException::class, fn () => $validator->validate(['seconds' => 20, 'nickname' => 'supprime-7'], $spec));
        $this->assertSame(['seconds' => ['multiple_of'], 'nickname' => ['not_reserved']], $error->fields);
        $this->assertSame(['seconds' => ['Doit être un multiple de 15.'], 'nickname' => ['Ce pseudonyme est réservé.']], $error->messages);
        $this->assertSame('multiple_of', $factory->names()[10]);
    }

    /**
     * @case PHP-VAL-03
     * Un nom déjà pris (y compris une règle fournie) ou mal formé est refusé à
     * l'enregistrement ; une fabrique qui ne rend pas une règle du bon nom est refusée à l'usage.
     */
    public function testRegistrationMistakesAreRefused(): void
    {
        $factory = new RuleFactory();
        $make = fn (array $params): RuleInterface => (new RuleFactory())->create('string');

        $this->assertThrows(\InvalidArgumentException::class, fn () => $factory->register('required', $make));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $factory->register('Bad-Name', $make));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $factory->register('', $make));

        $factory->register('lying', $make);
        $error = $this->assertThrows(\LogicException::class, fn () => $factory->create('lying'));
        $this->assertStringContainsString('lying', $error->getMessage());
    }

    /**
     * @case PHP-VAL-04
     * Les messages, en français, reprennent les paramètres de la règle.
     */
    public function testFrenchMessagesIncludeRuleParameters(): void
    {
        $factory = new RuleFactory();
        $expected = [
            'required' => 'Ce champ est obligatoire.',
            'string' => 'Doit être un texte.',
            'boolean' => 'Doit être vrai ou faux.',
            'min_length:12' => 'Au moins 12 caractères.',
            'min_length:1' => 'Au moins 1 caractère.',
            'max_length:280' => '280 caractères au plus.',
            'max_length:1' => '1 caractère au plus.',
            'email' => 'Adresse e-mail invalide.',
            'pattern:/^[A-Z]{6}$/' => 'Format invalide.',
            'in:insult,harassment,spam,other' => 'Valeur non autorisée.',
            'integer_between:1,6' => 'Doit être un entier entre 1 et 6.',
            'uuid' => 'Identifiant (UUID) invalide.',
        ];
        foreach ($expected as $spec => $message) {
            $this->assertSame($message, $factory->create($spec)->message(), $spec);
        }
    }

    /**
     * @case PHP-VAL-04
     * Une description de règles fausse est une erreur du code (500 journalisé), signalée dès
     * qu'on l'utilise, même si les données sont valides : règle inconnue, paramètre manquant
     * ou en trop, nombre invalide, bornes inversées, expression régulière invalide, liste vide,
     * élément qui n'est ni un texte ni une règle.
     */
    public function testInvalidRuleSpecificationsAreRefused(): void
    {
        $factory = new RuleFactory();
        $invalid = ['unknown', 'min_length', 'min_length:', 'min_length:-1', 'min_length:abc', 'max_length:3,4', 'required:1',
            'integer_between:1', 'integer_between:6,1', 'integer_between:a,b', 'pattern', 'pattern:[a-z', 'in', 'in:'];
        foreach ($invalid as $spec) {
            $error = $this->assertThrows(\InvalidArgumentException::class, fn () => $factory->create($spec), $spec);
            $this->assertStringContainsString(explode(':', $spec)[0], $error->getMessage(), $spec);
        }

        $this->assertThrows(\InvalidArgumentException::class, fn () => $this->validator->validate(['a' => 'x'], ['a' => ['string', 'nope']]));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $this->validator->validate(['a' => 'x'], ['a' => [42]]));
        $this->assertThrows(\InvalidArgumentException::class, fn () => $this->validator->validate(['a' => 'x'], ['a' => 'required']));
        // Une virgule ou un deux-points dans l'expression régulière ne la coupe pas.
        $this->assertTrue($factory->create('pattern:/^[a-z]{1,3}:[0-9]+$/')->passes('ab:12'));
    }

    /** @return array<string, list<string>> */
    private function signupSpec(): array
    {
        return [
            'nickname' => ['required', 'string', 'min_length:3', 'max_length:20', 'pattern:/^[A-Za-z0-9_-]+$/'],
            'email' => ['required', 'string', 'email', 'max_length:254'],
            'password' => ['required', 'string', 'min_length:12', 'max_length:64'],
            'avatar' => ['in:1,2,3'],
        ];
    }
}
